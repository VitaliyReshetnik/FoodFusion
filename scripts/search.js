// === Пошук елементів ===
const form = document.getElementById('searchForm');
const recipesBox = document.getElementById('recipes');
const overlay = document.querySelector('.overlay');
const popup = document.getElementById('filterPopup');
const filterBtn = document.getElementById('filterBtn');
const closeBtn = document.getElementById('closeFilters');
const resetBtn = document.getElementById('resetBtn');

function openFilters() {
  popup.classList.add('active');
  overlay.classList.add('active');
  document.body.classList.add('popup-open');
}

function closeFilters() {
  popup.classList.remove('active');
  overlay.classList.remove('active');
  document.body.classList.remove('popup-open');
}

filterBtn.onclick = openFilters;
closeBtn.onclick = closeFilters;
overlay.onclick = closeFilters;

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && popup.classList.contains('active')) {
    closeFilters();
  }
});

function createDualRangeSlider(minId, maxId, trackId, minLabel, maxLabel) {
  const minSlider = document.getElementById(minId);
  const maxSlider = document.getElementById(maxId);
  const rangeTrack = document.getElementById(trackId);
  const minOutput = document.getElementById(minLabel);
  const maxOutput = document.getElementById(maxLabel);

  const minLimit = parseInt(minSlider.min, 10);
  const maxLimit = parseInt(maxSlider.max, 10);
  const step = parseInt(minSlider.step || '1', 10);

  function clampValues(activeSlider = null) {
    let minVal = parseInt(minSlider.value, 10);
    let maxVal = parseInt(maxSlider.value, 10);

    if (minVal >= maxVal) {
      if (activeSlider === minSlider) {
        minVal = maxVal - step;
      } else {
        maxVal = minVal + step;
      }
    }

    minVal = Math.max(minLimit, Math.min(minVal, maxLimit - step));
    maxVal = Math.min(maxLimit, Math.max(maxVal, minLimit + step));

    minSlider.value = minVal;
    maxSlider.value = maxVal;
  }

  function render() {
    const minVal = parseInt(minSlider.value, 10);
    const maxVal = parseInt(maxSlider.value, 10);
    const percent1 = ((minVal - minLimit) / (maxLimit - minLimit)) * 100;
    const percent2 = ((maxVal - minLimit) / (maxLimit - minLimit)) * 100;

    rangeTrack.style.left = percent1 + '%';
    rangeTrack.style.width = (percent2 - percent1) + '%';

    minOutput.textContent = minVal;
    maxOutput.textContent = maxVal;
  }

  function handleInput(event) {
    clampValues(event.target);
    render();
  }

  minSlider.addEventListener('input', handleInput);
  maxSlider.addEventListener('input', handleInput);

  clampValues();
  render();

  return {
    reset() {
      clampValues();
      render();
    }
  };
}

const timeSlider = createDualRangeSlider('timeMin', 'timeMax', 'timeTrack', 'timeMinVal', 'timeMaxVal');
const ingredientSlider = createDualRangeSlider('ingMin', 'ingMax', 'ingTrack', 'ingMinVal', 'ingMaxVal');

async function loadRecipes() {
  const fd = new FormData(form);
  fd.append('ajax', '1');
  const params = new URLSearchParams(fd);

  recipesBox.classList.add('is-loading');

  try {
    const res = await fetch('search.php?' + params.toString(), {
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    });

    const html = await res.text();
    recipesBox.innerHTML = html;
  } catch (e) {
    recipesBox.innerHTML = "<div class='search-empty-state search-error-state'><div class='search-empty-icon'>⚠️</div><h3>Не вдалося завантажити результати</h3><p>Спробуй оновити пошук ще раз.</p></div>";
    console.error(e);
  } finally {
    recipesBox.classList.remove('is-loading');
  }
}

form.addEventListener('submit', (e) => {
  e.preventDefault();
  loadRecipes();
  closeFilters();
});

resetBtn.onclick = () => {
  form.reset();
  timeSlider.reset();
  ingredientSlider.reset();
  loadRecipes();
};

document.addEventListener('DOMContentLoaded', loadRecipes);