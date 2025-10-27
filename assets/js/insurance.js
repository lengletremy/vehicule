document.addEventListener('DOMContentLoaded', function() {
    const insuranceOptions = document.querySelectorAll('.insurance-option');
    const insuranceTypeInput = document.getElementById('insurance_type');
    const subtotalElement = document.getElementById('subtotal-price');

    // Prix de base du véhicule (extrait depuis le HTML)
    const vehiclePrice = parseFloat(document.querySelector('#price_vehicle').value);

    // Gérer la sélection d'assurance
    insuranceOptions.forEach(option => {
        const selectButton = option.querySelector('.select-insurance');

        selectButton.addEventListener('click', function() {
            // Désélectionner toutes les options
            insuranceOptions.forEach(opt => opt.classList.remove('selected'));

            // Sélectionner l'option actuelle
            option.classList.add('selected');

            // Mettre à jour le type d'assurance dans le formulaire
            const insuranceType = option.dataset.insurance;
            insuranceTypeInput.value = insuranceType;

            // Calculer et mettre à jour le prix total
            const insurancePrice = parseFloat(option.dataset.price || 0);
            const totalPrice = vehiclePrice + insurancePrice;

            // Formatter le prix pour l'affichage
            const formattedPrice = totalPrice.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            subtotalElement.textContent = formattedPrice + ' €';
        });
    });
});