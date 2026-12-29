/* Choisir un aliment du catalogue remplit son type et ses calories (modifiables ensuite). */
(function () {
    'use strict';
    var name = document.getElementById('food_name');
    if (!name) { return; }
    name.addEventListener('input', function () {
        document.querySelectorAll('#food-catalog option').forEach(function (option) {
            if (option.value !== name.value) { return; }
            document.getElementById('food_type').value = option.dataset.type;
            document.getElementById('total_calories').value = option.dataset.kcal;
        });
    });
})();
