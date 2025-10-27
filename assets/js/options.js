document.addEventListener('DOMContentLoaded', function() {
    const ajaxurl = vb_options_data.ajax_url;

    // Sélectionner les éléments
    const optionCards = document.querySelectorAll('.option-card');
    const selectedOptionsInput = document.getElementById('selected-options');
    const totalPriceElement = document.getElementById('total-price');
    const subtotalPriceElement = document.getElementById('subtotal-price');
    const optionsSummary = document.getElementById('selected-options-summary');

    // Inputs pour les options à compteur
    const additionalDriversInput = document.getElementById('additional-drivers-count');
    const babySeatsInput = document.getElementById('baby-seats-count');
    const boosterSeatsInput = document.getElementById('booster-seats-count');

    // Initialiser le prix total
    let currentTotal = 0;
    if (totalPriceElement) {
        const priceText = totalPriceElement.textContent.trim();
        currentTotal = parseFloat(priceText.replace(/\s/g, '').replace(',', '.')) || 0;
    }

    let selectedOptions = selectedOptionsInput.value ? selectedOptionsInput.value.split(',') : [];

    // Fonctions utilitaires
    function addOption(optionId, price) {
        if (!selectedOptions.includes(optionId)) {
            selectedOptions.push(optionId);
            updateSelectedOptions();
            updatePrice(price);
        }
    }

    function removeOption(optionId, price) {
        const index = selectedOptions.indexOf(optionId);
        if (index > -1) {
            selectedOptions.splice(index, 1);
            updateSelectedOptions();
            updatePrice(-price);
        }
    }

    function updateSelectedOptions() {
        selectedOptionsInput.value = selectedOptions.join(',');
        updateDisplayedOptions();
    }

    function updatePrice(priceChange) {
        priceChange = parseFloat(priceChange) || 0;
        currentTotal += priceChange;
        const formattedPrice = currentTotal.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        if (totalPriceElement) totalPriceElement.textContent = formattedPrice;
        if (subtotalPriceElement) subtotalPriceElement.textContent = formattedPrice + ' €';
    }

    function updateDisplayedOptions() {
        if (optionsSummary) {
            let summaryHtml = '';
            optionCards.forEach(card => {
                const optionId = card.dataset.optionId;
                const price = parseFloat(card.dataset.price) || 0;
                const name = card.querySelector('.option-title').textContent;
                const counterValue = card.querySelector('.counter-value');

                if (counterValue) {
                    const count = parseInt(counterValue.textContent, 10) || 0;
                    if (count > 0) {
                        summaryHtml += `<div>${count} x ${name}: ${(count * price).toFixed(2).replace('.', ',')} €</div>`;
                    }
                } else if (selectedOptions.includes(optionId)) {
                    summaryHtml += `<div>${name}: ${price.toFixed(2).replace('.', ',')} €</div>`;
                }
            });
            optionsSummary.innerHTML = summaryHtml;
        }
    }

    function saveCounterValueToSession(optionId, count) {
        if (!optionId) {
            console.error('Erreur: optionId non défini');
            return;
        }

        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'save_counter_option',
                option_id: optionId,
                count: count,
                vb_options_nonce: jQuery('#vb_options_nonce').val()
            },
            success: function(response) {
                console.log('AJAX Success:', response);
                if (!response.success) {
                    console.error('Erreur serveur:', response.data);
                }
            },
            error: function(error) {
                console.error('AJAX Error:', error);
            }
        });
    }

    // Initialiser les options
    updateDisplayedOptions();

    optionCards.forEach(card => {
        const toggleButton = card.querySelector('.toggle-option');
        const counterControls = card.querySelector('.counter-controls');
        const optionId = card.dataset.optionId;
        const optionPrice = parseFloat(card.dataset.price) || 0;

        if (!optionId) {
            console.error('Erreur: data-option-id non défini pour la carte:', card);
            return;
        }

        // Gestion des boutons toggle (options non-compteur)
        if (toggleButton) {
            if (selectedOptions.includes(optionId)) {
                card.classList.add('selected');
                toggleButton.textContent = 'AJOUTÉ';
            } else {
                card.classList.remove('selected');
                toggleButton.textContent = 'AJOUTER';
            }

            toggleButton.addEventListener('click', function() {
                if (toggleButton.textContent.trim() === 'AJOUTÉ') {
                    toggleButton.textContent = 'AJOUTER';
                    card.classList.remove('selected');
                    removeOption(optionId, optionPrice);
                } else {
                    toggleButton.textContent = 'AJOUTÉ';
                    card.classList.add('selected');
                    addOption(optionId, optionPrice);
                }
            });
        }

        // Gestion des compteurs
        if (counterControls) {
            const decreaseButton = counterControls.querySelector('.counter-decrease');
            const increaseButton = counterControls.querySelector('.counter-increase');
            const countElement = counterControls.querySelector('.counter-value');

            if (!countElement) {
                console.warn(`Élément counter-value non trouvé pour l'option: ${optionId}`);
                return;
            }

            let countInput = null;
            if (optionId === 'additional_driver') {
                countInput = additionalDriversInput;
            } else if (optionId === 'baby_seat') {
                countInput = babySeatsInput;
            } else if (optionId === 'booster_seat') {
                countInput = boosterSeatsInput;
            }

            let count = parseInt(countElement.textContent, 10) || 0;

            function updateCounterDisplay() {
                countElement.textContent = count;
                if (countInput) {
                    countInput.value = count;
                }
                if (count > 0) {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
                updateDisplayedOptions();
            }

            updateCounterDisplay();

            if (decreaseButton) {
                decreaseButton.addEventListener('click', function() {
                    if (count > 0) {
                        count--;
                        updateCounterDisplay();
                        updatePrice(-optionPrice);
                        saveCounterValueToSession(optionId, count);
                    }
                });
            }

            if (increaseButton) {
                increaseButton.addEventListener('click', function() {
                    count++;
                    updateCounterDisplay();
                    updatePrice(optionPrice);
                    saveCounterValueToSession(optionId, count);
                });
            }
        }
    });
});