function unitLabelFromType(type) {
    switch (type) {
        case 'g': return 'г';
        case 'ml': return 'мл';
        case 'piece': return 'шт';
        case 'tbsp': return 'ст.л.';
        default: return 'од.';
    }
}

const searchInput = document.getElementById("searchInput");
const searchBox = document.getElementById("searchResults");
const amountInput = document.getElementById("amountInput");
const unitLabelEl = document.getElementById("unitLabel");
const productTable = document.getElementById("productTable");
const totalsBox = document.getElementById("totalsBox");
const addProductBtn = document.getElementById("addProductBtn");

let selected = [];
let activeRequestId = 0;

function openSearchBox() {
    if (searchBox.innerHTML.trim() !== "") {
        searchBox.classList.add("is-open");
    }
}

function closeSearchBox() {
    searchBox.classList.remove("is-open");
}

function resetSelectedIngredient() {
    delete searchInput.dataset.id;
    delete searchInput.dataset.calories;
    delete searchInput.dataset.protein;
    delete searchInput.dataset.fat;
    delete searchInput.dataset.carbs;
    delete searchInput.dataset.unitType;
    delete searchInput.dataset.unitWeight;
    unitLabelEl.textContent = "од.";
}

function setIngredientToInput(ing) {
    searchInput.value = ing.name;
    searchInput.dataset.id = ing.id;
    searchInput.dataset.calories = ing.calories;
    searchInput.dataset.protein = ing.protein;
    searchInput.dataset.fat = ing.fat;
    searchInput.dataset.carbs = ing.carbs;
    searchInput.dataset.unitType = ing.unit_type;
    searchInput.dataset.unitWeight = ing.unit_weight;

    unitLabelEl.textContent = unitLabelFromType(ing.unit_type);
    amountInput.value = (ing.unit_type === 'piece' || ing.unit_type === 'tbsp') ? 1 : 100;

    closeSearchBox();
}

async function loadIngredients(query = "") {
    const requestId = ++activeRequestId;

    try {
        const res = await fetch("search_ingredients.php?q=" + encodeURIComponent(query));
        const data = await res.json();

        if (requestId !== activeRequestId) return;

        searchBox.innerHTML = "";

        if (!Array.isArray(data) || !data.length) {
            if (document.activeElement === searchInput) {
                searchBox.innerHTML = `<div class="result-item disabled">Нічого не знайдено</div>`;
                openSearchBox();
            } else {
                closeSearchBox();
            }
            return;
        }

        data.forEach(ing => {
            const item = document.createElement("div");
            item.className = "result-item";
            item.textContent = ing.name;

            item.addEventListener("mousedown", (e) => {
                e.preventDefault();
                setIngredientToInput(ing);
            });

            searchBox.appendChild(item);
        });

        if (document.activeElement === searchInput) {
            openSearchBox();
        }
    } catch (error) {
        searchBox.innerHTML = `<div class="result-item disabled">Помилка завантаження</div>`;
        openSearchBox();
    }
}

function renderEmptyState() {
    productTable.innerHTML = `
        <tr class="empty-row">
            <td colspan="7">
                <div class="table-empty-state">
                    <div class="table-empty-state__icon">🍽️</div>
                    <div class="table-empty-state__title">Поки що нічого не додано</div>
                    <div class="table-empty-state__text">Вибери продукт у пошуку, введи кількість і натисни «Додати»</div>
                </div>
            </td>
        </tr>
    `;
}

function updateTable() {
    if (!selected.length) {
        renderEmptyState();
        return;
    }

    productTable.innerHTML = "";

    selected.forEach((item, index) => {
        const row = document.createElement("tr");
        row.innerHTML = `
            <td>${item.name}</td>
            <td>${item.amount} ${unitLabelFromType(item.unitType)}</td>
            <td>${item.kcal.toFixed(1)}</td>
            <td>${item.prot.toFixed(1)}</td>
            <td>${item.fat.toFixed(1)}</td>
            <td>${item.carb.toFixed(1)}</td>
            <td><button class="remove-btn" type="button" onclick="removeItem(${index})">×</button></td>
        `;
        productTable.appendChild(row);
    });
}

function updateTotals() {
    let kcal = 0;
    let prot = 0;
    let fat = 0;
    let carb = 0;

    selected.forEach(item => {
        kcal += item.kcal;
        prot += item.prot;
        fat += item.fat;
        carb += item.carb;
    });

    totalsBox.textContent = `Всього: ${kcal.toFixed(1)} ккал • Б: ${prot.toFixed(1)} г • Ж: ${fat.toFixed(1)} г • В: ${carb.toFixed(1)} г`;
}

function removeItem(index) {
    selected.splice(index, 1);
    updateTable();
    updateTotals();
}
window.removeItem = removeItem;

searchInput.addEventListener("focus", () => {
    loadIngredients(searchInput.value.trim());
});

searchInput.addEventListener("input", () => {
    resetSelectedIngredient();
    loadIngredients(searchInput.value.trim());
});

searchInput.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        closeSearchBox();
    }
});

document.addEventListener("click", (e) => {
    if (!e.target.closest(".search-block")) {
        closeSearchBox();
    }
});

addProductBtn.addEventListener("click", () => {
    const id = searchInput.dataset.id;
    const name = searchInput.value.trim();
    const calories100 = parseFloat(searchInput.dataset.calories || 0);
    const protein100 = parseFloat(searchInput.dataset.protein || 0);
    const fat100 = parseFloat(searchInput.dataset.fat || 0);
    const carbs100 = parseFloat(searchInput.dataset.carbs || 0);
    const unitType = searchInput.dataset.unitType || 'g';
    const unitWeight = parseFloat(searchInput.dataset.unitWeight || 1);
    const amount = parseFloat(amountInput.value);

    if (!id || !name || !amount || amount <= 0) {
        return;
    }

    let grams;

    if (unitType === 'g' || unitType === 'ml') {
        grams = amount;
    } else {
        grams = amount > 10 ? amount : amount * unitWeight;
    }

    const kcal = calories100 * grams / 100;
    const prot = protein100 * grams / 100;
    const fat = fat100 * grams / 100;
    const carb = carbs100 * grams / 100;

    selected.push({
        source: "manual",
        name,
        unitType,
        amount,
        grams,
        kcal,
        prot,
        fat,
        carb
    });

    updateTable();
    updateTotals();

    searchInput.value = "";
    amountInput.value = "";
    resetSelectedIngredient();
    closeSearchBox();
});

async function addRecipeToCalculator(recipeId, btn) {
    try {
        const res = await fetch("get_recipe_ingredients.php?recipe_id=" + recipeId);
        const data = await res.json();

        data.forEach(row => {
            let grams;
            const unitType = row.unit_type;
            const value = parseFloat(row.value);
            const unitWeight = parseFloat(row.unit_weight);

            if (unitType === 'g' || unitType === 'ml') {
                grams = value;
            } else {
                grams = value > 10 ? value : value * unitWeight;
            }

            const kcal = row.calories * grams / 100;
            const prot = row.protein * grams / 100;
            const fat = row.fat * grams / 100;
            const carb = row.carbs * grams / 100;

            selected.push({
                source: "recipe",
                recipe_id: recipeId,
                name: row.name,
                amount: value,
                unitType,
                grams,
                kcal,
                prot,
                fat,
                carb
            });
        });

        updateTable();
        updateTotals();

        btn.style.display = "none";
        const removeBtn = btn.parentElement.querySelector(".recipe-remove-btn");
        if (removeBtn) {
            removeBtn.style.display = "inline-block";
        }
    } catch (error) {
        console.error("Помилка додавання рецепта:", error);
    }
}

function removeRecipeFromCalculator(recipeId, btn) {
    selected = selected.filter(item => item.recipe_id != recipeId);

    updateTable();
    updateTotals();

    btn.style.display = "none";
    const addBtn = btn.parentElement.querySelector(".recipe-add-btn");
    if (addBtn) {
        addBtn.style.display = "inline-block";
    }
}

document.querySelectorAll(".recipe-add-btn").forEach(btn => {
    btn.addEventListener("click", () => addRecipeToCalculator(btn.dataset.recipeId, btn));
});

document.querySelectorAll(".recipe-remove-btn").forEach(btn => {
    btn.addEventListener("click", () => removeRecipeFromCalculator(btn.dataset.recipeId, btn));
});

renderEmptyState();
updateTotals();