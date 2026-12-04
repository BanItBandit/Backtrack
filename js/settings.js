const card = document.querySelector('.settings-card');
const radios = document.querySelectorAll('input[name="settings-tab"]');
const sections = {
  security: document.getElementById('security'),
  account: document.getElementById('account'),
  requests: document.getElementById('requests'),
  admin: document.getElementById('admin'),   // null for non-admins
};

function showTab(name) {
  if (!sections[name]) {
    name = 'security';
  }
  for (const [key, section] of Object.entries(sections)) {
    if (section) {
      section.hidden = (key !== name);
    }
  }
  for (const radio of radios) {
    radio.checked = (radio.value === name);
  }
}

radios.forEach(radio => {
  radio.addEventListener('change', (event) => showTab(event.target.value));
});

// After a form save, the server tells us which tab to reopen.
showTab(card.dataset.openTab || 'security');

const deleteAccountButton = document.getElementById('delete-account-button-safe');
const deleteConfirmDialog = document.getElementById('delete-confirm');

deleteAccountButton.addEventListener('click', () => {
  deleteConfirmDialog.showModal();
});

// ---------- Admin: manage games ----------
if (sections.admin) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const gamesBox = document.getElementById('existing-games');
  const searchBox = document.getElementById('game-search');
  const platformFilter = document.getElementById('game-platform-filter');
  const statusFilter = document.getElementById('game-status-filter');
  let loadedGames = [];

  async function postAction(url, data) {
    const res = await fetch(url, {
      method: 'POST',
      body: new URLSearchParams({ ...data, csrf_token: csrfToken }),
    });
    return res.ok;
  }

  // Small helper: make an element with text (textContent, so it's safe).
  function el(tag, text = '', className = '') {
    const node = document.createElement(tag);
    node.textContent = text;
    if (className) {
      node.className = className;
    }
    return node;
  }

  async function loadGames() {
    const params = new URLSearchParams({
      q: searchBox.value,
      platform: platformFilter.value,
      status: statusFilter.value,
    });
    const res = await fetch('admin-games.php?' + params);
    if (!res.ok) {
      gamesBox.textContent = 'Could not load games.';
      return;
    }
    loadedGames = await res.json();
    renderGames();
  }

  function renderGames() {
    gamesBox.replaceChildren();

    if (loadedGames.length === 0) {
      gamesBox.append(el('p', 'No games match.'));
      return;
    }

    const table = el('table', '', 'admin-table');
    const head = table.createTHead().insertRow();
    for (const label of ['Game', 'Platform', 'Status', '']) {
      head.append(el('th', label));
    }

    const body = table.createTBody();
    for (const game of loadedGames) {
      const row = body.insertRow();
      row.append(el('td', game.game_name));
      row.append(el('td', game.platform_name));
      row.append(el('td', game.is_active ? 'Active' : 'Inactive',
                         game.is_active ? 'badge-active' : 'badge-inactive'));

      const actions = el('td');

      const edit = el('button', 'Edit', 'admin-action');
      edit.type = 'button';
      edit.addEventListener('click', () => openEdit(game));

      const toggle = el('button', game.is_active ? 'Deactivate' : 'Reactivate',
                        'admin-action' + (game.is_active ? ' danger' : ''));
      toggle.type = 'button';
      toggle.addEventListener('click', () => toggleGame(game));

      actions.append(edit, toggle);
      row.append(actions);
    }

    gamesBox.append(table);
  }

  const editDialog = document.getElementById('edit-game-dialog');
  const editForm = document.getElementById('edit-game-form');

  function openEdit(game) {
    editForm.elements.game_id.value = game.game_id;
    editForm.elements.game_name.value = game.game_name;
    editForm.elements.platform_id.value = game.platform_id;
    editForm.elements.game_description.value = game.game_description ?? '';

    for (const key of ['number_players_local_min', 'number_players_local_max',
                      'number_players_online_min', 'number_players_online_max']) {
      editForm.elements[key].value = game[key] ?? '';
    }

    for (const box of editForm.querySelectorAll('input[name="tag_ids[]"]')) {
      box.checked = game.tag_ids.includes(Number(box.value));
    }
    // Open the categories that contain a checked tag.
    for (const group of editForm.querySelectorAll('.tag-picker details')) {
      group.open = group.querySelector('input:checked') !== null;
    }

    editDialog.showModal();
  }

  document.getElementById('edit-cancel').addEventListener('click', () => editDialog.close());

  async function toggleGame(game) {
    if (game.is_active && !confirm(
      `Deactivate "${game.game_name}"? It will be hidden from the catalog. ` +
      'People who already own it keep it.')) {
      return;
    }
    const ok = await postAction('admin-game-toggle.php', {
      game_id: game.game_id,
      active: game.is_active ? 0 : 1,
    });
    if (!ok) {
      alert('Could not update that game.');
      return;
    }
    loadGames();
  }

  // Search waits for a short pause in typing so it doesn't fire on every key.
  let searchTimer;
  searchBox.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadGames, 250);
  });
  platformFilter.addEventListener('change', loadGames);
  statusFilter.addEventListener('change', loadGames);

  loadGames();

    // ----- Requests -----
  const requestsBox = document.getElementById('user-requests');
  const requestSearch = document.getElementById('request-search');
  const requestStatusFilter = document.getElementById('request-status-filter');
  const addGameForm = document.querySelector('form[action="add-game.php"]');
  let loadedRequests = [];

  async function loadRequests() {
    const params = new URLSearchParams({
      q: requestSearch.value,
      status: requestStatusFilter.value,
    });
    const res = await fetch('admin-requests.php?' + params);
    if (!res.ok) {
      requestsBox.textContent = 'Could not load requests.';
      return;
    }
    loadedRequests = await res.json();
    renderRequests();
  }

  function renderRequests() {
    requestsBox.replaceChildren();

    if (loadedRequests.length === 0) {
      requestsBox.append(el('p', 'No requests match.'));
      return;
    }

    const table = el('table', '', 'admin-table');
    const head = table.createTHead().insertRow();
    for (const label of ['Game', 'Requested by', 'Date', 'Status', '']) {
      head.append(el('th', label));
    }

    const body = table.createTBody();
    for (const req of loadedRequests) {
      const row = body.insertRow();

      const gameCell = el('td');
      gameCell.append(el('strong', req.requested_title));
      gameCell.append(el('small', req.platform_name));
      if (req.notes) {
        gameCell.append(el('small', 'Note: ' + req.notes));
      }
      row.append(gameCell);

      row.append(el('td', req.username));
      row.append(el('td', req.created));
      row.append(el('td', req.status, 'request-badge request-' + req.status.toLowerCase()));

      const actions = el('td');
      if (req.status === 'Pending') {
        actions.append(requestButton('Approve', () => setRequestStatus(req, 'Approved')));
        actions.append(requestButton('Decline', () => setRequestStatus(req, 'Declined'), true));
      } else {
        actions.append(requestButton('Reopen', () => setRequestStatus(req, 'Pending')));
      }
      if (req.status !== 'Declined') {
        actions.append(requestButton('Add game', () => prefillAddGame(req)));
      }
      row.append(actions);
    }

    requestsBox.append(table);
  }

  function requestButton(label, onClick, danger = false) {
    const button = el('button', label, 'admin-action' + (danger ? ' danger' : ''));
    button.type = 'button';
    button.addEventListener('click', onClick);
    return button;
  }

  async function setRequestStatus(req, status) {
    const ok = await postAction('admin-requests-update.php', {
      request_id: req.request_id,
      status: status,
    });
    if (!ok) {
      alert('Could not update that request.');
      return;
    }
    loadRequests();
  }

    // ----- Tags -----
  const tagsBox = document.getElementById('existing-tags');
  const tagSearch = document.getElementById('tag-search');
  const tagCategoryFilter = document.getElementById('tag-category-filter');
  let loadedTags = [];

  // Like postAction, but also returns the server's error message.
  async function postForResult(url, data) {
    const res = await fetch(url, {
      method: 'POST',
      body: new URLSearchParams({ ...data, csrf_token: csrfToken }),
    });
    let body = {};
    try {
      body = await res.json();
    } catch (e) {
      // not JSON: keep the default message
    }
    return { ok: res.ok, error: body.error || 'Something went wrong.' };
  }

  async function loadTags() {
    const params = new URLSearchParams({
      q: tagSearch.value,
      category: tagCategoryFilter.value,
    });
    const res = await fetch('admin-tags.php?' + params);
    if (!res.ok) {
      tagsBox.textContent = 'Could not load tags.';
      return;
    }
    loadedTags = await res.json();
    renderTags();
  }

  function renderTags() {
    tagsBox.replaceChildren();

    if (loadedTags.length === 0) {
      tagsBox.append(el('p', 'No tags match.'));
      return;
    }

    const table = el('table', '', 'admin-table');
    const head = table.createTHead().insertRow();
    for (const label of ['Tag', 'Category', 'Games', '']) {
      head.append(el('th', label));
    }

    const body = table.createTBody();
    for (const tag of loadedTags) {
      const row = body.insertRow();
      row.append(el('td', tag.tag_name));
      row.append(el('td', tag.category));
      row.append(el('td', String(tag.games)));

      const actions = el('td');
      actions.append(requestButton('Rename', () => renameTag(tag)));
      actions.append(requestButton('Delete', () => deleteTag(tag), true));
      row.append(actions);
    }

    tagsBox.append(table);
  }

  async function renameTag(tag) {
    const name = prompt('Rename tag:', tag.tag_name);
    if (name === null || name.trim() === '' || name.trim() === tag.tag_name) {
      return;
    }
    const result = await postForResult('admin-tag-update.php', {
      tag_id: tag.tag_id,
      tag_name: name.trim(),
    });
    if (!result.ok) {
      alert(result.error);
      return;
    }
    loadTags();
  }

  async function deleteTag(tag) {
    const used = tag.games === 1 ? '1 game' : `${tag.games} games`;
    if (!confirm(`Delete the tag "${tag.tag_name}"? It will be removed from ${used}. This can't be undone.`)) {
      return;
    }
    const ok = await postAction('admin-tag-delete.php', { tag_id: tag.tag_id });
    if (!ok) {
      alert('Could not delete that tag.');
      return;
    }
    loadTags();
  }

  let tagTimer;
  tagSearch.addEventListener('input', () => {
    clearTimeout(tagTimer);
    tagTimer = setTimeout(loadTags, 250);
  });
  tagCategoryFilter.addEventListener('change', loadTags);

  loadTags();

    // ----- Users -----
  const usersBox = document.getElementById('user-accounts');
  const userSearch = document.getElementById('user-search');
  const userRoleFilter = document.getElementById('user-role-filter');
  let loadedUsers = [];

  async function loadUsers() {
    const params = new URLSearchParams({
      q: userSearch.value,
      role: userRoleFilter.value,
    });
    const res = await fetch('admin-users.php?' + params);
    if (!res.ok) {
      usersBox.textContent = 'Could not load users.';
      return;
    }
    loadedUsers = await res.json();
    renderUsers();
  }

  function renderUsers() {
    usersBox.replaceChildren();

    if (loadedUsers.length === 0) {
      usersBox.append(el('p', 'No users match.'));
      return;
    }

    const table = el('table', '', 'admin-table');
    const head = table.createTHead().insertRow();
    for (const label of ['User', 'Email', 'Role', '']) {
      head.append(el('th', label));
    }

    const body = table.createTBody();
    for (const user of loadedUsers) {
      const row = body.insertRow();

      const nameCell = el('td');
      nameCell.append(el('strong', user.username + (user.is_you ? ' (you)' : '')));
      if (user.display_name) {
        nameCell.append(el('small', user.display_name));
      }
      row.append(nameCell);

      row.append(el('td', user.email));
      row.append(el('td', user.is_admin ? 'Admin' : 'User',
                          user.is_admin ? 'badge-active' : 'badge-inactive'));

      const actions = el('td');
      if (!user.is_you) {
        actions.append(user.is_admin
          ? requestButton('Remove admin', () => setUserRole(user, false), true)
          : requestButton('Make admin', () => setUserRole(user, true)));
      }
      row.append(actions);
    }

    usersBox.append(table);
  }

  async function setUserRole(user, makeAdmin) {
    const message = makeAdmin
      ? `Make "${user.username}" an admin? They will be able to edit the catalog, tags, requests, and other users' roles.`
      : `Remove admin access from "${user.username}"?`;
    if (!confirm(message)) {
      return;
    }
    const result = await postForResult('admin-user-role.php', {
      user_id: user.user_id,
      admin: makeAdmin ? 1 : 0,
    });
    if (!result.ok) {
      alert(result.error);
      return;
    }
    loadUsers();
  }

  let userTimer;
  userSearch.addEventListener('input', () => {
    clearTimeout(userTimer);
    userTimer = setTimeout(loadUsers, 250);
  });
  userRoleFilter.addEventListener('change', loadUsers);

  loadUsers();

  // Fill in the Add a Game form from a request, then scroll to it.
  function prefillAddGame(req) {
    addGameForm.elements.game_name.value = req.requested_title;
    addGameForm.elements.platform_id.value = req.platform_id;
    addGameForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    addGameForm.elements.game_name.focus();
  }

  let requestTimer;
  requestSearch.addEventListener('input', () => {
    clearTimeout(requestTimer);
    requestTimer = setTimeout(loadRequests, 250);
  });
  requestStatusFilter.addEventListener('change', loadRequests);

  loadRequests();
}