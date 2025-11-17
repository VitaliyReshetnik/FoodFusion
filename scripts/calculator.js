// =============================
// Переклад одиниць
// =============================
function unitLabelFromType(type) {
    switch (type) {
        case 'g': return 'г';
        case 'ml': return 'мл';
        case 'piece': return 'шт';
        case 'tbsp': return 'ст.л.';
        default: return 'од.';
    }
}

const searchInput  = document.getElementById("searchInput");
const searchBox    = document.getElementById("searchResults");
const amountInput  = document.getElementById("amountInput");
const unitLabelEl  = document.getElementById("unitLabel");
let selected = []; // всі продукти у списку

// =============================
// АВТОПОШУК ПРОДУКТІВ
// =============================
async function loadIngredients(query = "") {

    const res = await fetch("search_ingredients.php?q=" + encodeURIComponent(query));
    const data = await res.json();

    searchBox.innerHTML = "";

    if (!data.length) {
        searchBox.innerHTML = `<div class="result-item disabled">Нічого не знайдено</div>`;
        searchBox.style.display = "block";
        return;
    }

    data.forEach(ing => {
        const div = document.createElement("div");
        div.className = "result-item";
        div.textContent = ing.name;

        div.onclick = () => {
            searchInput.value = ing.name;
            searchInput.dataset.id        = ing.id;
            searchInput.dataset.calories  = ing.calories;
            searchInput.dataset.protein   = ing.protein;
            searchInput.dataset.fat       = ing.fat;
            searchInput.dataset.carbs     = ing.carbs;
            searchInput.dataset.unitType  = ing.unit_type;
            searchInput.dataset.unitWeight = ing.unit_weight;

            unitLabelEl.textContent = unitLabelFromType(ing.unit_type);

            amountInput.value = (ing.unit_type === 'piece' || ing.unit_type === 'tbsp') ? 1 : 100;

            searchBox.style.display = "none";
        };

        searchBox.appendChild(div);
    });

    searchBox.style.display = "block";
}

searchInput.addEventListener("focus", () => loadIngredients(""));
searchInput.addEventListener("input", () => {
    loadIngredients(searchInput.value.trim());
});

// =============================
// ДОДАВАННЯ ПРОДУКТА
// =============================
document.getElementById("addProductBtn").onclick = function () {

    const id        = searchInput.dataset.id;
    const name      = searchInput.value;
    const calories100 = parseFloat(searchInput.dataset.calories || 0);
    const protein100  = parseFloat(searchInput.dataset.protein || 0);
    const fat100      = parseFloat(searchInput.dataset.fat || 0);
    const carbs100    = parseFloat(searchInput.dataset.carbs || 0);
    const unitType    = searchInput.dataset.unitType || 'g';
    const unitWeight  = parseFloat(searchInput.dataset.unitWeight || 1);
    const amount      = parseFloat(amountInput.value);

    if (!id || !amount || amount <= 0) return;

    let grams;

    if (unitType === 'g' || unitType === 'ml') {
        grams = amount;
    } else {
        grams = amount > 10 ? amount : amount * unitWeight;
    }

    const kcal = calories100 * grams / 100;
    const prot = protein100 * grams / 100;
    const fat  = fat100 * grams / 100;
    const carb = carbs100 * grams / 100;

    selected.push({ source:"manual", name, unitType, amount, grams, kcal, prot, fat, carb });

    updateTable();
    updateTotals();

    searchInput.value = "";
    amountInput.value = "";
    unitLabelEl.textContent = "од.";
};


// =============================
// ПОКАЗ ТАБЛИЦІ
// =============================
function updateTable() {
    const tbody = document.getElementById("productTable");
    tbody.innerHTML = "";

    selected.forEach((item, i) => {
        tbody.innerHTML += `
        <tr>
            <td>${item.name}</td>
            <td>${item.amount} ${unitLabelFromType(item.unitType)}</td>
            <td>${item.kcal.toFixed(1)}</td>
            <td>${item.prot.toFixed(1)}</td>
            <td>${item.fat.toFixed(1)}</td>
            <td>${item.carb.toFixed(1)}</td>
            <td><button class="remove-btn" onclick="removeItem(${i})">X</button></td>
        </tr>`;
    });
}

function removeItem(i) {
    selected.splice(i, 1);
    updateTable();
    updateTotals();
}
window.removeItem = removeItem;


// =============================
// ПІДСУМОК
// =============================
function updateTotals() {
    let kcal=0, prot=0, fat=0, carb=0;

    selected.forEach(i => {
        kcal += i.kcal;
        prot += i.prot;
        fat  += i.fat;
        carb += i.carb;
    });

    document.getElementById("totalsBox").textContent =
        `Всього: ${kcal.toFixed(1)} ккал • Б: ${prot.toFixed(1)} г • Ж: ${fat.toFixed(1)} г • В: ${carb.toFixed(1)} г`;
}


// =============================
// ДОДАВАННЯ РЕЦЕПТА
// =============================
async function addRecipeToCalculator(recipeId, btn) {
    const res = await fetch("get_recipe_ingredients.php?recipe_id=" + recipeId);
    const data = await res.json();

    data.forEach(row => {

        let grams;
        const unitType = row.unit_type;
        const value = parseFloat(row.value);
        const unitWeight = parseFloat(row.unit_weight);

        if (unitType === 'g' || unitType === 'ml') grams = value;
        else grams = value > 10 ? value : value * unitWeight;

        const kcal = row.calories * grams / 100;
        const prot = row.protein * grams / 100;
        const fat  = row.fat * grams / 100;
        const carb = row.carbs * grams / 100;

        selected.push({
            source: "recipe",
            recipe_id: recipeId,
            name: row.name,
            amount: value,
            unitType,
            grams,
            kcal, prot, fat, carb
        });
    });

    updateTable();
    updateTotals();

    btn.style.display = "none";
    btn.parentElement.querySelector(".recipe-remove-btn").style.display = "inline-block";
}

function removeRecipeFromCalculator(recipeId, btn) {
    selected = selected.filter(i => i.recipe_id != recipeId);

    updateTable();
    updateTotals();

    btn.style.display = "none";
    btn.parentElement.querySelector(".recipe-add-btn").style.display = "inline-block";
}

document.querySelectorAll(".recipe-add-btn").forEach(btn =>
    btn.onclick = () => addRecipeToCalculator(btn.dataset.recipeId, btn)
);

document.querySelectorAll(".recipe-remove-btn").forEach(btn =>
    btn.onclick = () => removeRecipeFromCalculator(btn.dataset.recipeId, btn)
);
