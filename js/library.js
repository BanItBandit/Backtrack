const statusInputs = document.querySelectorAll('.status-control input');
let changed = false;
let originalStatus = null;
let pendingStatus = null;
const removeButton = document.getElementById('remove-button');
const saveButton = document.getElementById('save-button');
const backToTopButton = document.getElementById('back-to-top');

const scrollThreshold = 200;

window.addEventListener('scroll', () => {
  backToTopButton.classList.toggle('show', window.scrollY > scrollThreshold);
});

backToTopButton.addEventListener('click', () => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  window.scrollTo({
    top: 0,
    behavior: reducedMotion ? 'auto' : 'smooth',
  });
});

dialog.addEventListener('gameloaded', (e) => {
  for (const input of statusInputs) {
    input.checked = false;
  }

  if (document.querySelector('.library-page') || document.querySelector('.wishlist-page')) {
    originalStatus = e.detail.status;
    pendingStatus = originalStatus;

    for (const input of statusInputs) {
      input.checked = (input.value === originalStatus);
    }
  }
});

for (const input of statusInputs) {
  input.addEventListener('change', async () => {
    if (saveButton) {
      pendingStatus = input.value;
      return;
    }

    let updateEndpoint = 'library-update.php';

    if (document.querySelector('.wishlist-page')) {
      updateEndpoint = 'wishlist-update.php';
    }

    // if (document.querySelector('.browse-page')) {
    //   updateEndpoint = 'browse-update.php';
    // }

    const ok = await postAction(updateEndpoint, {
      game_id: currentGameId,
      status: input.value,
    });

    if (!ok) {
      alert('Could not save that change.');
      return;
    }

    changed = true;
  });
}

if (saveButton) {
  saveButton.addEventListener('click', async () => {
    if (pendingStatus === originalStatus) {
      dialog.close();
      return;
    }

    const updateEndpoint = document.querySelector('.wishlist-page')
      ? 'wishlist-update.php'
      : 'library-update.php';
    const ok = await postAction(updateEndpoint, {
      game_id: currentGameId,
      status: pendingStatus,
    });

    if (!ok) {
      alert('Could not save that change.');
      return;
    }

    changed = true;
    dialog.close();
  });
}

// When the card closes, refresh the page so the grid, strip, and stats match.
dialog.addEventListener('close', () => {
  if (changed) {
    location.reload();
  }
});


removeButton.addEventListener('click', async () => {
  const isWishlist = document.querySelector('.wishlist-page') !== null;
  const listName = isWishlist ? 'wishlist' : 'library';

  if (!confirm(`Remove this game from your ${listName}?`)) {
    return;
  }
  let removeEndpoint = 'library-remove.php';

  if (isWishlist) {
    removeEndpoint = 'wishlist-remove.php';
  }

  if (document.querySelector('.browse-page')) {
    removeEndpoint = null; // No remove button on browse, so this should never happen.
  }

const ok = await postAction(removeEndpoint, {
  game_id: currentGameId
});
  if (!ok) {
    alert('Could not remove that game.');
    return;
  }
  location.reload();
});

const libraryForm = document.querySelector('.library-form') || document.querySelector('.wishlist-form') || document.querySelector('.browse-form');
const sortDir = document.getElementById('sort-dir');

// Changing the sort menu re-submits the form right away.
document.querySelector('.sort-dropdown').addEventListener('change', () => {
  libraryForm.requestSubmit();
});

// The arrow flips the hidden direction value, then submits.
document.getElementById('sort-by').addEventListener('click', () => {
  sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  libraryForm.requestSubmit();
});

for (const box of document.querySelectorAll('.filter-group input')) {
  box.addEventListener('change', () => libraryForm.requestSubmit());
}
