function loadReviews(recipeId) {
    fetch("review_list.php?recipe_id=" + recipeId)
        .then(res => res.text())
        .then(html => {
            document.getElementById("reviews-list").innerHTML = html;
        });
}

document.addEventListener("click", e => {
    if (e.target.classList.contains("star")) {
        const value = e.target.dataset.value;
        const recipe = e.target.closest(".star-rating").dataset.recipe;

        fetch("review_rating.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "recipe_id=" + recipe + "&rating=" + value
        })
        .then(r => r.text())
        .then(t => {
            if (t === "ok") {
                // оновлюємо зірки
                document.querySelectorAll(".star").forEach(st => {
                    st.classList.toggle("active", st.dataset.value <= value);
                });
            }
        });
    }
});

document.getElementById("save-review")?.addEventListener("click", e => {
    const recipeId = e.target.dataset.recipe;
    const text = document.getElementById("review-text").value;

    fetch("review_add.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "recipe_id=" + recipeId + "&comment=" + encodeURIComponent(text)
    })
    .then(r => r.text())
    .then(t => {
        if (t === "no_rating") {
            alert("Спочатку постав рейтинг ⭐");
        } else if (t === "ok") {
            loadReviews(recipeId);
            alert("Відгук збережено!");
        }
    });
});
