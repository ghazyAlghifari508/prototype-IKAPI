// Community core: the ported prototype community screens (discovery, profile, discussion room, topic and the
// reply-to-comment page). The source is a single-page app that switches views in place; here each view is its own
// Blade page, so the behavioural changes are (a) `showView` navigates for cross-page views and (b) the two boot
// handlers run once with a tolerant `getElementById`, because no page contains every control the SPA had.
//
// Ported from docs/design/prototype-copy/user/komunitas_literasi_desktop.html lines 1-3084 (renderers, reply
// graph, permission paint). Data comes from the server payload only: everything else was prototype state.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';
import { showFlash } from '../shared/flash.js';

export function initCommunity(cfg) {
  // Boot once per page. The bundle carries one thin boot per community screen; a duplicated boot would
  // bind the reply/comment handlers twice (measured: five listeners on #reply-view-form -> five replies).
  if (window.__ikapiCommunityBooted) return;
  window.__ikapiCommunityBooted = true;

  var CORE = { page: cfg.page, booting: true, directoryUrl: cfg.directoryUrl };

  /* ---------- server payload (the only data source) ---------- */

  /* Blade injects window.IKAPI_P7_DATA on every community page. Without it there is nothing real to render, so
     the module stops instead of falling back to a prototype dataset. */
  var SERVER = window.IKAPI_P7_DATA && typeof window.IKAPI_P7_DATA === 'object' ? window.IKAPI_P7_DATA : null;

  if (!SERVER) {
    console.error('[ikapi] window.IKAPI_P7_DATA tidak tersedia; halaman komunitas tidak dirender.');
    return;
  }

  /* The payload is fixed for the whole page load (every write reloads), so the rows are mapped once. */
  var serverCommunities = (SERVER.communities || []).map(function (comm) {
    return {
      id: comm.id,
      name: comm.name,
      focus: comm.focus,
      focusLabel: comm.focusLabel,
      location: comm.location,
      shortDesc: comm.shortDesc,
      fullDesc: comm.fullDesc,
      photo: comm.photo,
      photoAlt: comm.photoAlt,
      focusPoints: comm.focusPoints || [],
      status: comm.status || 'active',
      topicCount: comm.topicCount,
      replyCount: comm.replyCount,
      lastActivityAt: comm.lastActivityAt || null
    };
  });

  var serverTopics = (SERVER.topics || []).map(function (topic) {
    return {
      id: topic.id || topic.reference,
      reference: topic.reference,
      communityId: topic.communityId,
      title: topic.title,
      body: topic.body,
      authorName: topic.authorName,
      createdAt: topic.createdAt,
      dateText: topic.dateText || '',
      replyCount: typeof topic.replyCount === 'number' ? topic.replyCount : null,
      lastActivityAt: topic.lastActivityAt || null
    };
  });

  var serverReplies = (SERVER.replies || []).map(function (reply) {
    return {
      id: reply.reference,
      reference: reply.reference,
      topicId: reply.topicId,
      communityId: reply.communityId,
      parentReplyId: reply.parentReference || null,
      body: reply.body,
      authorName: reply.authorName,
      createdAt: reply.createdAt,
      dateText: reply.dateText || ''
    };
  });

  /* Endpoint templates carry __community__ / __topic__ / __reply__ placeholders. */
  function endpoint(name, replacements) {
    var templates = (SERVER && SERVER.endpoints) || {};
    var url = templates[name];
    if (!url) return null;

    Object.keys(replacements || {}).forEach(function (key) {
      url = url.split('__' + key + '__').join(encodeURIComponent(String(replacements[key])));
    });

    return url;
  }

  /* HttpError carries the server message plus, for a 422, the field errors. */
  function errorText(error, fallback) {
    if (error && error.errors) {
      var keys = Object.keys(error.errors);
      for (var i = 0; i < keys.length; i += 1) {
        var value = error.errors[keys[i]];
        var first = Array.isArray(value) ? value[0] : value;
        if (first) return String(first);
      }
    }

    if (error && typeof error.message === 'string' && error.message !== '') return error.message;

    return fallback || 'Permintaan tidak dapat diproses.';
  }

  function announceServerMessage(payload, fallback) {
    var message = payload && typeof payload.message === 'string' && payload.message !== '' ? payload.message : fallback;
    announce(message);
    showFlash(message, 'success');
  }

  /* Sign-in prompt for a guest: the endpoint stays the guard, the control just cannot fire. */
  function signInPrompt(container, lead) {
    container.textContent = '';
    container.appendChild(document.createTextNode(lead + ' '));
    var login = document.createElement('a');
    login.href = loginUrlFor(null);
    login.className = 'font-semibold text-primary hover:underline';
    login.textContent = 'Masuk ke akun';
    container.appendChild(login);
  }

  /* ---------- directory ---------- */

    var currentFilter = 'all';
    var searchQuery = '';
    var currentView = 'explore';   // 'explore' | 'profile'
    var profileId = null;

    function activeCommunities() {
      return serverCommunities.filter(function (comm) { return (comm.status || 'active') === 'active'; });
    }

    /* The signed-in active account, straight from the server payload. */
    function currentAccount() {
      return SERVER.authenticated && SERVER.user
        ? { id: SERVER.user.id, name: SERVER.user.name, role: 'buyer' }
        : null;
    }

    function announce(message) {
      var el = document.getElementById('sr-announcer');
      if (el) el.textContent = message;
    }

    function showNotice(text) {
      var notice = document.getElementById('directory-notice');
      if (!notice) return;
      notice.textContent = text || '';
      notice.classList.toggle('hidden', !text);
    }

    function communityById(id) {
      for (var i = 0; i < serverCommunities.length; i += 1) {
        if (serverCommunities[i].id === id) return serverCommunities[i];
      }

      return null;
    }

    /* ---------------- cards ---------------- */

    function buildCard(comm) {
      var article = document.createElement('article');
      article.className = 'community-card flex flex-col gap-4 rounded-2xl border border-border-subtle bg-white p-4 transition-colors hover:border-primary/40 sm:flex-row';
      article.setAttribute('data-id', comm.id);

      var media = document.createElement('div');
      media.className = 'aspect-[4/3] w-full shrink-0 overflow-hidden rounded-xl border border-border-subtle bg-surface-neutral sm:aspect-auto sm:h-[150px] sm:w-[190px]';
      var img = document.createElement('img');
      img.src = comm.photo;
      img.alt = comm.photoAlt;
      img.loading = 'lazy';
      img.className = 'h-full w-full object-cover';
      media.appendChild(img);

      var body = document.createElement('div');
      body.className = 'flex min-w-0 flex-1 flex-col';

      var head = document.createElement('div');
      head.className = 'flex items-start justify-between gap-3';
      var name = document.createElement('h3');
      name.className = 'text-[16px] font-bold leading-snug text-ink-body';
      name.textContent = comm.name;
      head.appendChild(name);

      var place = document.createElement('p');
      place.className = 'mt-1 flex items-center gap-1.5 text-[12.5px] text-ink-muted';
      var pin = document.createElement('span');
      pin.className = 'material-symbols-outlined text-[15px] text-primary';
      pin.setAttribute('aria-hidden', 'true');
      pin.textContent = 'location_on';
      var placeText = document.createElement('span');
      placeText.textContent = comm.location;
      place.appendChild(pin);
      place.appendChild(placeText);

      var focus = document.createElement('span');
      focus.className = 'mt-2 text-[11px] font-bold uppercase tracking-wider text-primary';
      focus.textContent = comm.focusLabel;

      var desc = document.createElement('p');
      desc.className = 'mt-1.5 line-clamp-2 text-[13px] leading-relaxed text-ink-muted';
      desc.textContent = comm.shortDesc;

      var actionWrap = document.createElement('div');
      actionWrap.className = 'mt-3 sm:mt-auto sm:pt-3';
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'inline-flex cursor-pointer items-center gap-1.5 text-[13px] font-bold text-primary transition-colors hover:text-primary-hover';
      button.textContent = 'Lihat Komunitas';
      var arrow = document.createElement('span');
      arrow.className = 'material-symbols-outlined text-[16px]';
      arrow.setAttribute('aria-hidden', 'true');
      arrow.textContent = 'arrow_forward';
      button.appendChild(arrow);
      button.addEventListener('click', function () { openProfile(comm.id, button); });
      actionWrap.appendChild(button);

      body.appendChild(head);
      body.appendChild(place);
      body.appendChild(focus);
      body.appendChild(desc);
      body.appendChild(actionWrap);

      article.appendChild(media);
      article.appendChild(body);
      return article;
    }

    function emptyCard(container) {
      container.textContent = '';
      container.classList.add('hidden');
    }

    /* ---------------- directory ---------------- */

    function filteredCommunities(list) {
      var result = list.slice();
      if (currentFilter !== 'all') {
        result = result.filter(function (comm) { return comm.focus === currentFilter; });
      }
      if (searchQuery) {
        var q = searchQuery.toLowerCase();
        result = result.filter(function (comm) {
          return comm.name.toLowerCase().indexOf(q) !== -1 ||
            comm.shortDesc.toLowerCase().indexOf(q) !== -1 ||
            comm.focusLabel.toLowerCase().indexOf(q) !== -1 ||
            comm.location.toLowerCase().indexOf(q) !== -1;
        });
      }
      return result;
    }

    function renderDirectory() {
      var grid = document.getElementById('directory-grid');
      var countEl = document.getElementById('directory-count');
      var noResults = document.getElementById('view-noresults');
      var empty = document.getElementById('view-empty');
      if (!grid) return;

      var all = activeCommunities();
      var list = filteredCommunities(all);

      if (countEl) countEl.textContent = list.length + ' komunitas ditemukan';
      grid.textContent = '';

      /* No communities at all and no match are different states: the module owns both. */
      if (!all.length) {
        emptyCard(grid);
        if (noResults) { noResults.classList.add('hidden'); noResults.classList.remove('flex'); }
        if (empty) { empty.classList.remove('hidden'); empty.classList.add('flex'); }
        return;
      }

      if (!list.length) {
        emptyCard(grid);
        if (empty) { empty.classList.add('hidden'); empty.classList.remove('flex'); }
        if (noResults) { noResults.classList.remove('hidden'); noResults.classList.add('flex'); }
        return;
      }

      grid.classList.remove('hidden');
      if (noResults) { noResults.classList.add('hidden'); noResults.classList.remove('flex'); }
      if (empty) { empty.classList.add('hidden'); empty.classList.remove('flex'); }
      list.forEach(function (comm) { grid.appendChild(buildCard(comm)); });
    }

    /* ---------------- profile ---------------- */

    function actionClass(kind) {
      return kind === 'primary'
        ? 'inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl bg-primary px-4 text-[13.5px] font-bold text-white transition-colors hover:bg-primary-hover'
        : 'inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-border-subtle bg-white px-4 text-[13.5px] font-semibold text-ink-body transition-colors hover:bg-surface-neutral';
    }

    function renderProfileActions(comm) {
      var wrap = document.getElementById('profile-actions');
      wrap.textContent = '';

      if (!currentAccount()) {
        /* The endpoint is the guard; a guest gets the real sign-in page. */
        var signIn = document.createElement('a');
        signIn.className = actionClass('primary');
        signIn.href = loginUrlFor();
        signIn.textContent = 'Masuk ke Akun';
        wrap.appendChild(signIn);
        return;
      }

      var open = document.createElement('button');
      open.type = 'button';
      open.className = actionClass('primary');
      open.textContent = 'Buka Ruang Diskusi';
      open.addEventListener('click', function () { openRoom(comm.id); });
      wrap.appendChild(open);
    }

    function renderProfile(comm) {
      document.getElementById('profile-photo').src = comm.photo;
      document.getElementById('profile-photo').alt = comm.photoAlt;
      document.getElementById('profile-focus').textContent = comm.focusLabel;
      document.getElementById('profile-name').textContent = comm.name;
      document.getElementById('profile-location').textContent = comm.location;
      document.getElementById('profile-short').textContent = comm.shortDesc;
      document.getElementById('profile-about').textContent = comm.fullDesc;
      document.getElementById('profile-info-location').textContent = comm.location;
      document.getElementById('profile-info-focus').textContent = comm.focusLabel;

      var list = document.getElementById('profile-focus-list');
      list.textContent = '';
      var points = comm.focusPoints || [];
      var pointsHeading = list.previousElementSibling;
      if (pointsHeading && pointsHeading.tagName === 'H3') {
        pointsHeading.classList.toggle('hidden', points.length === 0);
      }
      points.forEach(function (point) {
        var li = document.createElement('li');
        li.textContent = point;
        list.appendChild(li);
      });

      renderProfileActions(comm);
      renderProfilePreview(comm.id);
    }

    function showView(view) {
      currentView = view;

      var sections = { explore: 'view-explore', profile: 'view-profile', room: 'view-room', topic: 'view-topic', reply: 'view-reply' };
      Object.keys(sections).forEach(function (key) {
        var el = document.getElementById(sections[key]);
        if (!el) return;
        var active = key === view;
        el.classList.toggle('hidden', !active);
        el.classList.toggle('flex', active && key !== 'explore');
      });

      if (view === 'explore') renderDirectory();
      paintTopBack(view);
    }

    /* The navigation back-link lives in the top bar. */
    function paintTopBack(view) {
      var hero = document.getElementById('hero-section');
      if (hero) hero.classList.toggle('hidden', view !== 'explore');
      var profileBack = document.getElementById('top-back-profile');
      var roomBack = document.getElementById('top-back-room');
      var topicBack = document.getElementById('top-back-topic');
      var replyBack = document.getElementById('top-back-reply');
      if (replyBack) replyBack.classList.toggle('hidden', view !== 'reply');
      if (profileBack) profileBack.classList.toggle('hidden', view !== 'profile');
      if (roomBack) roomBack.classList.toggle('hidden', view !== 'room');
      if (topicBack) topicBack.classList.toggle('hidden', view !== 'topic');
    }

    function openProfile(communityId) {
      var comm = communityById(communityId);

      if (!comm) {
        showNotice('Komunitas yang kamu buka tidak ditemukan. Pilih komunitas lain dari direktori.');
        showView('explore');
        return;
      }

      if ((comm.status || 'active') !== 'active') {
        profileId = comm.id;
        renderProfileUnavailable(comm);
        showView('profile');
        window.scrollTo({ top: 0, behavior: 'auto' });
        return;
      }

      showNotice('');
      profileId = comm.id;
      resetProfilePanels();
      renderProfile(comm);
      showView('profile');

      var heading = document.getElementById('profile-name');
      heading.setAttribute('tabindex', '-1');
      heading.focus({ preventScroll: true });
      window.scrollTo({ top: 0, behavior: 'auto' });
    }

    function closeProfile() {
      var id = profileId;
      showView('explore');

      var target = null;
      if (id) {
        target = document.querySelector('.community-card[data-id="' + id + '"] button');
      }
      if (!target) target = document.getElementById('community-search');
      if (target) target.focus();
      window.scrollTo({ top: 0, behavior: 'auto' });
    }

    function focusDiscussions() {
      var slot = document.getElementById('discussions');
      if (!slot) return;
      slot.scrollIntoView({ block: 'center' });
      slot.focus({ preventScroll: true });
    }

    /* ---------------- account ---------------- */

    function loginUrlFor() {
      return SERVER.loginUrl || '/masuk';
    }

    /* ---------------- search / filter ---------------- */

    function handleSearchInput(event) {
      searchQuery = event.target.value.trim();
      showNotice('');
      if (currentView !== 'explore') showView('explore');
      renderDirectory();
    }

    function selectFilter(filterKey) {
      currentFilter = filterKey;
      showNotice('');

      document.querySelectorAll('.filter-chip').forEach(function (chip) {
        var active = chip.getAttribute('data-filter') === filterKey;
        chip.className = active
          ? 'filter-chip px-3.5 py-1.5 rounded-xl text-[13px] font-semibold transition-all bg-primary text-white shadow-xs shrink-0 cursor-pointer'
          : 'filter-chip px-3.5 py-1.5 rounded-xl text-[13px] font-semibold transition-all bg-surface-neutral text-ink-body hover:bg-surface-soft hover:text-primary border border-border-subtle shrink-0 cursor-pointer';
        chip.setAttribute('aria-pressed', active ? 'true' : 'false');
      });

      if (currentView !== 'explore') showView('explore');
      renderDirectory();
    }

    function resetSearchState() {
      searchQuery = '';
      currentFilter = 'all';
      var input = document.getElementById('community-search');
      if (input) input.value = '';
      selectFilter('all');
    }

    /* ---------------- wiring ---------------- */

    function bootDiscovery() {
      document.getElementById('btn-back-to-directory').addEventListener('click', closeProfile);

      var params = new URLSearchParams(window.location.search);
      var requested = params.get('komunitas');
      if (requested) {
        openProfile(requested);
      } else {
        showView('explore');
      }
    }
  

  /* ---------- discussion (topics, replies, reports) ---------- */

  var BODY_LIMIT = 2000;
  var REPLY_LIMIT = 1200;

  var DISCUSSION_REASONS = [
    { id: 'spam', label: 'Spam atau promosi' },
    { id: 'abuse', label: 'Kata kasar atau pelecehan' },
    { id: 'hate', label: 'Ujaran kebencian atau diskriminasi' },
    { id: 'privacy', label: 'Membagikan informasi pribadi' },
    { id: 'other', label: 'Alasan lainnya' }
  ];

  var topicSort = 'newest';
  var activeCommunityId = null;
  var activeTopicId = null;
  var reportTarget = null;
  var menuTarget = null;
  var discussionBusy = false;
  var composerLocked = false;
  var composerReturnFocus = null;

  /* ---------------- rows ---------------- */

  function topicById(id) {
    for (var i = 0; i < serverTopics.length; i += 1) {
      if (serverTopics[i].id === id) return serverTopics[i];
    }

    return null;
  }

  function topicsFor(communityId) {
    return serverTopics.filter(function (topic) { return topic.communityId === communityId; });
  }

  function repliesOfTopic(topicId) {
    return serverReplies.filter(function (reply) { return reply.topicId === topicId; });
  }

  /* Reply counts come from the topic row: the room and the profile ship topics without their replies. */
  function visibleReplyCount(topicId) {
    var topic = topicById(topicId);

    return topic && typeof topic.replyCount === 'number'
      ? topic.replyCount
      : repliesOfTopic(topicId).length;
  }

  function lastActivityFor(topic) {
    return topic && topic.lastActivityAt ? topic.lastActivityAt : (topic ? topic.createdAt : '');
  }

  function canPostIn(communityId) {
    var comm = communityById(communityId);
    if (!comm || (comm.status || 'active') !== 'active') return false;

    /* The write endpoints require an authenticated active account; this only paints the controls. */
    return !!currentAccount();
  }

  function renderProfileUnavailable(comm) {
    var panel = document.getElementById('profile-unavailable');
    if (!panel) return;
    document.getElementById('profile-identity').classList.add('hidden');
    document.getElementById('profile-body').classList.add('hidden');
    panel.classList.remove('hidden');
    panel.querySelector('[data-unavailable-name]').textContent = comm.name;
  }

  function resetProfilePanels() {
    var panel = document.getElementById('profile-unavailable');
    if (panel) panel.classList.add('hidden');
    var identity = document.getElementById('profile-identity');
    if (identity) identity.classList.remove('hidden');
    var body = document.getElementById('profile-body');
    if (body) body.classList.remove('hidden');
  }

  /* Server rows carry both the ISO stamp and the Asia/Jakarta label; a payload-less page keeps relative text. */
  function stamp(record) {
    if (record && typeof record.dateText === 'string' && record.dateText !== '') return record.dateText;

    return relativeTime(record ? record.createdAt : '');
  }

  function relativeTime(iso) {
    var then = new Date(iso).getTime();
    if (isNaN(then)) return '';
    var minutes = Math.round((Date.now() - then) / 60000);
    if (minutes < 1) return 'baru saja';
    if (minutes < 60) return minutes + ' menit lalu';
    var hours = Math.round(minutes / 60);
    if (hours < 24) return hours + ' jam lalu';
    var days = Math.round(hours / 24);
    if (days < 30) return days + ' hari lalu';
    return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
  }

  /* ---------------- profile preview ---------------- */

  function renderProfilePreview(communityId) {
    var list = document.getElementById('profile-discussion-preview');
    var empty = document.getElementById('profile-discussion-empty');
    if (!list) return;

    var topics = topicsFor(communityId).sort(function (a, b) {
      return new Date(b.createdAt) - new Date(a.createdAt);
    }).slice(0, 2);

    list.textContent = '';
    if (!topics.length) {
      list.classList.add('hidden');
      if (empty) empty.classList.remove('hidden');
      return;
    }

    list.classList.remove('hidden');
    if (empty) empty.classList.add('hidden');

    topics.forEach(function (topic) {
      var row = document.createElement('div');
      row.className = 'py-3';

      /* Title is regular semantic text, not a button and not clickable. */
      var title = document.createElement('h4');
      title.className = 'text-[14px] font-bold leading-snug text-ink-body';
      title.textContent = topic.title;

      /* Short text preview */
      var preview = document.createElement('p');
      preview.className = 'mt-1 line-clamp-2 text-[13px] leading-relaxed text-ink-muted';
      preview.textContent = topic.body;

      var footer = document.createElement('div');
      footer.className = 'mt-2 flex items-center justify-between gap-3';

      var meta = document.createElement('p');
      meta.className = 'text-[12px] text-ink-muted';
      meta.textContent = topic.authorName + '  ' + stamp(topic);

      var replies = visibleReplyCount(topic.id);
      var replyLink = document.createElement('a');
      replyLink.href = '?topik=' + encodeURIComponent(topic.id);
      replyLink.className = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-border-subtle bg-white px-2.5 py-1.5 text-[12px] font-semibold text-primary transition-colors hover:bg-surface-soft hover:border-primary/30 shrink-0';
      if (replies === 0) {
        replyLink.setAttribute('aria-label', 'Lihat diskusi ' + topic.title + ', belum ada balasan');
      } else {
        replyLink.setAttribute('aria-label', 'Lihat ' + replies + ' balasan pada topik ' + topic.title);
      }
      var countIcon = document.createElement('span');
      countIcon.className = 'material-symbols-outlined text-[15px]';
      countIcon.setAttribute('aria-hidden', 'true');
      countIcon.textContent = 'chat_bubble';
      var countLabel = document.createElement('span');
      countLabel.textContent = replies + ' balasan';
      replyLink.appendChild(countIcon);
      replyLink.appendChild(countLabel);
      replyLink.addEventListener('click', function (e) {
        e.preventDefault();
        openTopic(topic.id);
      });

      footer.appendChild(meta);
      footer.appendChild(replyLink);

      row.appendChild(title);
      row.appendChild(preview);
      row.appendChild(footer);
      list.appendChild(row);
    });
  }

  /* ---------------- discussion room ---------------- */

  function openRoom(communityId) {
    var comm = communityById(communityId);
    if (!comm) {
      showNotice('Komunitas yang kamu buka tidak ditemukan. Pilih komunitas lain dari direktori.');
      showView('explore');
      return;
    }

    if ((comm.status || 'active') !== 'active') {
      openProfile(comm.id);
      return;
    }

    activeCommunityId = comm.id;
    activeTopicId = null;
    showNotice('');
    document.getElementById('room-community').textContent = comm.name;

    paintRoomPermission();
    renderRoom();
    showView('room');
    window.scrollTo({ top: 0, behavior: 'auto' });
  }

  function paintRoomPermission() {
    var buttons = [
      document.getElementById('btn-new-topic'),
      document.getElementById('btn-empty-new-topic')
    ].filter(Boolean);
    var note = document.getElementById('room-permission-note');
    var comm = communityById(activeCommunityId);
    var allowed = canPostIn(activeCommunityId);

    buttons.forEach(function (button) {
      button.disabled = !allowed;
      button.className = allowed
        ? 'inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-[13.5px] font-bold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2'
        : 'inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-xl border border-border-subtle bg-surface-neutral px-4 text-[13.5px] font-bold text-ink-muted';
    });

    var emptyBox = document.getElementById('room-empty');
    if (emptyBox) {
      var emptyHeading = emptyBox.querySelector('h3');
      var emptyDesc = emptyBox.querySelector('p');
      if (emptyHeading) emptyHeading.textContent = 'Belum ada topik diskusi';
      if (emptyDesc) emptyDesc.textContent = allowed
        ? 'Mulai pembahasan pertama di komunitas ini.'
        : 'Belum ada pembahasan di komunitas ini.';
    }

    if (!note) return;
    note.textContent = '';
    if (allowed) return;

    if (comm && (comm.status || 'active') !== 'active') {
      note.textContent = 'Komunitas ini sedang tidak menerima diskusi baru.';
      return;
    }

    signInPrompt(note, 'Masuk ke akun untuk membuat topik diskusi.');
  }

  /* ---- Balas Komentar subview ---- */
  var activeReplyParentId = null;

  function openReplyView(replyId) {
    var parent = repliesOfTopic(activeTopicId).filter(function (reply) { return reply.id === replyId; })[0] || null;
    var topic = topicById(activeTopicId);

    if (!parent || !topic || parent.topicId !== topic.id) {
      activeReplyParentId = null;
      document.getElementById('reply-parent-card').classList.add('hidden');
      document.getElementById('reply-parent-unavailable').classList.remove('hidden');
      document.getElementById('reply-view-form').classList.add('hidden');
      document.getElementById('reply-view-restricted').classList.add('hidden');
      showView('reply');
      window.scrollTo({ top: 0, behavior: 'auto' });
      return;
    }

    activeReplyParentId = parent.id;
    document.getElementById('reply-parent-unavailable').classList.add('hidden');
    document.getElementById('reply-parent-card').classList.remove('hidden');

    document.getElementById('reply-parent-name').textContent = parent.authorName;
    document.getElementById('reply-parent-author').textContent = parent.authorName;
    document.getElementById('reply-parent-time').textContent = stamp(parent);
    document.getElementById('reply-parent-avatar').textContent = (parent.authorName || '?').trim().charAt(0).toUpperCase();
    document.getElementById('reply-parent-body').textContent = parent.body;

    var input = document.getElementById('reply-view-input');
    input.value = '';
    document.getElementById('reply-view-counter').textContent = '0/' + REPLY_LIMIT;
    document.getElementById('reply-view-error').classList.add('hidden');
    paintReplyViewPermission(topic);

    showView('reply');
    window.scrollTo({ top: 0, behavior: 'auto' });

    if (canPostIn(topic.communityId)) input.focus();
  }

  function paintReplyViewPermission(topic) {
    var form = document.getElementById('reply-view-form');
    var restricted = document.getElementById('reply-view-restricted');
    var allowed = !!topic && canPostIn(topic.communityId);

    form.classList.toggle('hidden', !allowed);
    restricted.classList.toggle('hidden', allowed);

    if (allowed) return;

    signInPrompt(restricted, 'Masuk ke akun untuk membalas komentar.');
  }

  function closeReplyView() {
    activeReplyParentId = null;
    if (activeTopicId) openTopic(activeTopicId);
    else if (activeCommunityId) openRoom(activeCommunityId);
    else showView('explore');
  }

  function submitReplyView(event) {
    if (event) event.preventDefault();
    if (discussionBusy) return;

    var topic = topicById(activeTopicId);
    var parent = activeReplyParentId
      ? repliesOfTopic(activeTopicId).filter(function (reply) { return reply.id === activeReplyParentId; })[0]
      : null;
    var input = document.getElementById('reply-view-input');
    var error = document.getElementById('reply-view-error');
    var text = input.value.trim();

    error.classList.add('hidden');

    if (!topic || !parent || parent.topicId !== topic.id) {
      error.textContent = 'Komentar yang dibalas sudah tidak tersedia.';
      error.classList.remove('hidden');
      return;
    }

    if (!canPostIn(topic.communityId)) {
      error.textContent = 'Masuk ke akun untuk membalas komentar.';
      error.classList.remove('hidden');
      return;
    }

    if (!text) {
      error.textContent = 'Tulis balasan terlebih dahulu.';
      error.classList.remove('hidden');
      return;
    }

    submitServerReply(topic, parent.id, text, error, document.getElementById('reply-view-submit'));
  }

  function renderRoom() {
    var list = document.getElementById('topic-list');
    var empty = document.getElementById('room-empty');
    if (!list) return;

    var topics = topicsFor(activeCommunityId);

    if (topicSort === 'last-activity') {
      topics.sort(function (a, b) { return new Date(lastActivityFor(b)) - new Date(lastActivityFor(a)); });
    } else {
      topics.sort(function (a, b) { return new Date(b.createdAt) - new Date(a.createdAt); });
    }

    paintSortTabs();
    list.textContent = '';

    if (!topics.length) {
      list.classList.add('hidden');
      if (empty) { empty.classList.remove('hidden'); empty.classList.add('flex'); }
      return;
    }

    list.classList.remove('hidden');
    if (empty) { empty.classList.add('hidden'); empty.classList.remove('flex'); }

    topics.forEach(function (topic) {
      list.appendChild(buildTopicRow(topic));
    });
  }

  function paintSortTabs() {
    var newest = document.getElementById('sort-newest');
    var activity = document.getElementById('sort-last-activity');
    if (!newest || !activity) return;

    var newestActive = topicSort === 'newest';
    newest.setAttribute('aria-selected', newestActive ? 'true' : 'false');
    newest.className = 'sort-tab rounded-lg px-3 py-1.5 text-[12.5px] ' +
      (newestActive ? 'bg-surface-neutral font-bold text-primary' : 'font-semibold text-ink-muted hover:text-ink-body');
    activity.setAttribute('aria-selected', newestActive ? 'false' : 'true');
    activity.className = 'sort-tab rounded-lg px-3 py-1.5 text-[12.5px] ' +
      (newestActive ? 'font-semibold text-ink-muted hover:text-ink-body' : 'bg-surface-neutral font-bold text-primary');
  }

  function avatarFor(name, sizeClass) {
    var avatar = document.createElement('span');
    avatar.className = 'grid shrink-0 place-items-center rounded-full bg-surface-soft font-bold text-primary ' + sizeClass;
    avatar.setAttribute('aria-hidden', 'true');
    avatar.textContent = (name || '?').trim().charAt(0).toUpperCase();
    return avatar;
  }

  function buildTopicRow(topic) {
    var row = document.createElement('article');
    row.className = 'flex gap-3 py-4';

    row.appendChild(avatarFor(topic.authorName, 'h-9 w-9 text-[13px]'));

    var main = document.createElement('div');
    main.className = 'min-w-0 flex-1';

    /* Title is prominent regular semantic text, not clickable. */
    var title = document.createElement('h3');
    title.className = 'text-[16px] font-bold leading-snug text-ink-body';
    title.textContent = topic.title;

    var preview = document.createElement('p');
    preview.className = 'mt-1.5 line-clamp-2 text-[13.5px] leading-relaxed text-ink-muted';
    preview.textContent = topic.body;

    var footer = document.createElement('div');
    footer.className = 'mt-2.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2';

    var replies = visibleReplyCount(topic.id);
    var meta = document.createElement('p');
    meta.className = 'text-[12.5px] text-ink-muted';
    meta.textContent = topic.authorName + '  ' + stamp(topic);

    /* Icon + reply count is the explicit navigation link. */
    var replyLink = document.createElement('a');
    replyLink.href = '?topik=' + encodeURIComponent(topic.id);
    replyLink.className = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-border-subtle bg-white px-2.5 py-1.5 text-[12.5px] font-semibold text-primary transition-colors hover:bg-surface-soft hover:border-primary/30 shrink-0';
    if (replies === 0) {
      replyLink.setAttribute('aria-label', 'Lihat diskusi ' + topic.title + ', belum ada balasan');
    } else {
      replyLink.setAttribute('aria-label', 'Lihat ' + replies + ' balasan pada topik ' + topic.title);
    }
    var countIcon = document.createElement('span');
    countIcon.className = 'material-symbols-outlined text-[16px]';
    countIcon.setAttribute('aria-hidden', 'true');
    countIcon.textContent = 'chat_bubble';
    var countLabel = document.createElement('span');
    countLabel.textContent = replies + ' balasan';
    replyLink.appendChild(countIcon);
    replyLink.appendChild(countLabel);
    replyLink.addEventListener('click', function (e) {
      e.preventDefault();
      openTopic(topic.id);
    });

    footer.appendChild(meta);
    footer.appendChild(replyLink);

    main.appendChild(title);
    main.appendChild(preview);
    main.appendChild(footer);
    row.appendChild(main);
    return row;
  }

  /* ---------------- topic detail ---------------- */

  function openTopic(topicId) {
    var topic = topicById(topicId);
    var previousTopicId = activeTopicId;
    activeTopicId = topicId;

    /* An unsent reply belongs to the topic it was typed in, so switching topics
       clears the composer instead of carrying the draft across. */
    if (previousTopicId !== topicId) {
      var draft = document.getElementById('reply-input');
      if (draft) draft.value = '';
      var draftError = document.getElementById('reply-error');
      if (draftError) draftError.classList.add('hidden');
      var draftCounter = document.getElementById('reply-counter');
      if (draftCounter) draftCounter.textContent = '0/' + REPLY_LIMIT;
    }

    if (!topic) {
      document.getElementById('topic-content').classList.add('hidden');
      document.getElementById('topic-unavailable').classList.remove('hidden');
      showView('topic');
      window.scrollTo({ top: 0, behavior: 'auto' });
      return;
    }

    if (!activeCommunityId) activeCommunityId = topic.communityId;

    document.getElementById('topic-unavailable').classList.add('hidden');
    document.getElementById('topic-content').classList.remove('hidden');
    document.getElementById('topic-content').classList.add('flex');

    renderTopic(topic);
    renderReplies(topic);
    paintReplyPermission(topic);
    showView('topic');
    window.scrollTo({ top: 0, behavior: 'auto' });

    var heading = document.getElementById('topic-title');
    heading.setAttribute('tabindex', '-1');
    heading.focus({ preventScroll: true });
  }

  function renderTopic(topic) {
    var comm = communityById(topic.communityId);
    document.getElementById('topic-community').textContent = comm ? comm.name : '';
    document.getElementById('topic-title').textContent = topic.title;
    document.getElementById('topic-meta').textContent =
      'Diposting ' + stamp(topic) + ' oleh ' + topic.authorName;
    document.getElementById('topic-body').textContent = topic.body;

    var slot = document.getElementById('topic-menu-slot');
    slot.textContent = '';
    slot.appendChild(buildMenuButton(topic, 'topic'));
  }



  function renderReplies(topic) {
    var list = document.getElementById('reply-list');
    var empty = document.getElementById('reply-empty');
    var count = document.getElementById('reply-count');
    if (!list) return;

    var all = repliesOfTopic(topic.id);
    var byId = {};
    all.forEach(function (reply) { byId[reply.id] = reply; });

    var childrenOf = {};
    var roots = [];

    all.forEach(function (reply) {
      var parent = reply.parentReplyId ? byId[reply.parentReplyId] : null;
      if (parent) {
        childrenOf[parent.id] = childrenOf[parent.id] || [];
        childrenOf[parent.id].push(reply);
      } else {
        roots.push(reply);
      }
    });

    var byTime = function (a, b) { return new Date(a.createdAt) - new Date(b.createdAt); };
    roots.sort(byTime);
    Object.keys(childrenOf).forEach(function (key) { childrenOf[key].sort(byTime); });

    var visible = visibleReplyCount(topic.id);
    count.textContent = visible + ' balasan';
    list.textContent = '';

    if (!roots.length) {
      list.classList.add('hidden');
      if (empty) empty.classList.remove('hidden');
      return;
    }

    list.classList.remove('hidden');
    list.classList.add('thread-list');
    if (empty) empty.classList.add('hidden');

    var rendered = {};
    roots.forEach(function (root) {
      list.appendChild(buildReplyNode(root, 0, childrenOf, rendered, null));
    });
  }

  var THREAD_MAX_DEPTH = 2;

  /* Flattens every descendant of a node so a deep chain never squeezes the text
     column; each entry keeps its real parent for the "Membalas" context label. */
  function collectDescendants(replyId, childrenOf, rendered, out) {
    (childrenOf[replyId] || []).forEach(function (child) {
      if (rendered[child.id]) return;
      rendered[child.id] = true;
      out.push({ reply: child, parentId: replyId });
      collectDescendants(child.id, childrenOf, rendered, out);
    });
    return out;
  }

  function buildReplyNode(reply, depth, childrenOf, rendered, parentAuthor) {
    if (rendered[reply.id]) return document.createDocumentFragment();
    rendered[reply.id] = true;

    var children = (childrenOf[reply.id] || []).filter(function (child) { return !rendered[child.id]; });
    var node = document.createElement('div');
    node.className = 'thread-node';
    node.setAttribute('data-reply-id', reply.id);

    node.appendChild(buildThreadRow(buildReplyBody(reply), children.length > 0, parentAuthor));

    if (children.length) {
      var childrenWrap = document.createElement('div');
      childrenWrap.className = 'thread-children';

      if (depth >= THREAD_MAX_DEPTH) {
        /* Deeper levels keep their real parentReplyId but stay visually flat. */
        var flat = [];
        children.forEach(function (child) {
          if (rendered[child.id]) return;
          rendered[child.id] = true;
          flat.push({ reply: child, parentId: reply.id });
          collectDescendants(child.id, childrenOf, rendered, flat);
        });
        flat.sort(function (a, b) { return new Date(a.reply.createdAt) - new Date(b.reply.createdAt); });
        flat.forEach(function (entry) {
          var parentReply = entry.parentId === reply.id ? reply : null;
          var label = parentReply ? parentReply.authorName : parentAuthorOf(entry.parentId);
          childrenWrap.appendChild(buildFlatReply(entry.reply, label));
        });
      } else {
        children.forEach(function (child) {
          childrenWrap.appendChild(buildReplyNode(child, depth + 1, childrenOf, rendered, reply.authorName));
        });
      }

      if (childrenWrap.children.length) node.appendChild(childrenWrap);
    }

    return node;
  }

  function parentAuthorOf(replyId) {
    var found = repliesOfTopic(activeTopicId).filter(function (item) { return item.id === replyId; })[0];
    return found ? found.authorName : '';
  }

  /* One comment = avatar rail + content column. */
  function buildThreadRow(content, hasChildren, parentAuthor) {
    var row = document.createElement('div');
    row.className = 'thread-row';

    var rail = document.createElement('div');
    rail.className = 'thread-rail';

    rail.appendChild(avatarFor(content.getAttribute('data-author') || '', 'h-9 w-9 text-[12px]'));

    if (hasChildren) {
      var line = document.createElement('span');
      line.className = 'thread-rail-line';
      line.setAttribute('aria-hidden', 'true');
      rail.appendChild(line);
    }

    var column = document.createElement('div');
    column.className = 'thread-content';

    if (parentAuthor) {
      var context = document.createElement('p');
      context.className = 'thread-context';
      var contextIcon = document.createElement('span');
      contextIcon.className = 'material-symbols-outlined';
      contextIcon.setAttribute('aria-hidden', 'true');
      contextIcon.textContent = 'subdirectory_arrow_right';
      var contextText = document.createElement('span');
      contextText.textContent = 'Membalas ' + parentAuthor;
      context.appendChild(contextIcon);
      context.appendChild(contextText);
      column.appendChild(context);
    }

    column.appendChild(content);

    row.appendChild(rail);
    row.appendChild(column);
    return row;
  }

  /* Deep descendants keep their connector-free compact form. */
  function buildFlatReply(reply, parentAuthor) {
    var node = document.createElement('div');
    node.className = 'thread-node';
    node.setAttribute('data-reply-id', reply.id);
    node.appendChild(buildThreadRow(buildReplyBody(reply), false, parentAuthor || null));
    return node;
  }

  function buildReplyBody(reply) {
    var row = document.createElement('article');
    row.setAttribute('data-author', reply.authorName || '');

    var head = document.createElement('div');
    head.className = 'flex items-start justify-between gap-3';

    var who = document.createElement('div');
    who.className = 'flex min-w-0 items-center gap-2.5';
    var whoText = document.createElement('div');
    var name = document.createElement('p');
    name.className = 'text-[13.5px] font-bold text-ink-body';
    name.textContent = reply.authorName;
    var time = document.createElement('p');
    time.className = 'text-[12px] text-ink-muted';
    time.textContent = stamp(reply);
    whoText.appendChild(name);
    whoText.appendChild(time);
    who.appendChild(whoText);

    var actions = document.createElement('div');
    actions.className = 'flex shrink-0 items-center gap-2';

    var canReply = canPostIn(reply.communityId);
    var replyButton = document.createElement('button');
    replyButton.type = 'button';
    replyButton.disabled = !canReply;
    replyButton.className = canReply
      ? 'inline-flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-[12px] font-semibold text-ink-muted transition-colors hover:bg-surface-soft hover:text-primary'
      : 'inline-flex cursor-not-allowed items-center gap-1 rounded-lg px-2 py-1 text-[12px] font-semibold text-ink-muted opacity-50';
    var replyIcon = document.createElement('span');
    replyIcon.className = 'material-symbols-outlined text-[15px]';
    replyIcon.setAttribute('aria-hidden', 'true');
    replyIcon.textContent = 'reply';
    var replyText = document.createElement('span');
    replyText.textContent = 'Balas';
    replyButton.appendChild(replyIcon);
    replyButton.appendChild(replyText);
    replyButton.addEventListener('click', function () {
      if (!canPostIn(reply.communityId)) return;
      openReplyView(reply.id);
    });

    actions.appendChild(replyButton);
    actions.appendChild(buildMenuButton(reply, 'reply'));

    head.appendChild(who);
    head.appendChild(actions);

    var body = document.createElement('p');
    body.className = 'mt-2 whitespace-pre-line text-[14px] leading-relaxed text-ink-body';
    body.textContent = reply.body;

    row.appendChild(head);
    row.appendChild(body);
    return row;
  }

  function paintReplyPermission(topic) {
    var form = document.getElementById('reply-form');
    var restricted = document.getElementById('reply-restricted');
    if (!form || !restricted) return;

    if (canPostIn(topic.communityId)) {
      form.classList.remove('hidden');
      form.classList.add('flex');
      restricted.classList.add('hidden');
      return;
    }

    form.classList.add('hidden');
    form.classList.remove('flex');
    restricted.classList.remove('hidden');

    signInPrompt(restricted, 'Masuk ke akun untuk membalas diskusi.');
  }

  /* ---------------- report menu ---------------- */

  function buildMenuButton(item, kind) {
    var wrap = document.createElement('div');
    wrap.className = 'relative shrink-0';

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'grid h-8 w-8 cursor-pointer place-items-center rounded-lg text-ink-muted transition-colors hover:bg-surface-neutral hover:text-ink-body';
    button.setAttribute('aria-label', 'Aksi untuk ' + (kind === 'topic' ? 'topik' : 'balasan') + ' ini');
    button.setAttribute('aria-haspopup', 'menu');
    button.setAttribute('aria-expanded', 'false');
    var icon = document.createElement('span');
    icon.className = 'material-symbols-outlined text-[18px]';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = 'more_horiz';
    button.appendChild(icon);

    button.addEventListener('click', function (event) {
      event.stopPropagation();
      var alreadyOpen = !menuIsHidden() && menuTarget && menuTarget.item && menuTarget.item.id === item.id;
      if (alreadyOpen) { closeContentMenu(); return; }
      openContentMenu(button, item, kind);
    });

    function menuIsHidden() {
      var menu = document.getElementById('content-menu');
      return !menu || menu.classList.contains('hidden');
    }

    wrap.appendChild(button);
    return wrap;
  }

  function openContentMenu(anchor, item, kind) {
    var menu = document.getElementById('content-menu');

    menu.textContent = '';
    menuTarget = { item: item, kind: kind };

    /* Reporting is the only action the server offers on community content. */
    var actions = [{ id: 'report', icon: 'flag', label: 'Laporkan' }];

    actions.forEach(function (action) {
      var button = document.createElement('button');
      button.type = 'button';
      button.setAttribute('role', 'menuitem');
      button.className = 'flex w-full cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-[13px] font-medium transition-colors hover:bg-surface-neutral text-ink-body';
      var actionIcon = document.createElement('span');
      actionIcon.className = 'material-symbols-outlined text-[17px]';
      actionIcon.setAttribute('aria-hidden', 'true');
      actionIcon.textContent = action.icon;
      var actionLabel = document.createElement('span');
      actionLabel.textContent = action.label;
      button.appendChild(actionIcon);
      button.appendChild(actionLabel);
      button.addEventListener('click', function () {
        closeContentMenu();
        openReport(item, kind);
      });
      menu.appendChild(button);
    });

    menu.classList.remove('hidden');
    var rect = anchor.getBoundingClientRect();
    var width = menu.offsetWidth || 180;
    var height = menu.offsetHeight || 60;
    var left = Math.min(rect.right - width, window.innerWidth - width - 8);
    var top = rect.bottom + 6;
    if (top + height > window.innerHeight - 8) top = Math.max(8, rect.top - height - 6);
    menu.style.left = Math.max(8, left) + 'px';
    menu.style.top = top + 'px';
    anchor.setAttribute('aria-expanded', 'true');

    var first = menu.querySelector('button');
    if (first) first.focus();
  }

  function closeContentMenu() {
    var menu = document.getElementById('content-menu');
    if (!menu || menu.classList.contains('hidden')) return;
    menu.classList.add('hidden');
    menuTarget = null;
  }

  /* ---------------- composer ---------------- */

  function openComposer() {
    /* No account, no composer: an unauthorised click does nothing and the endpoint stays the guard. */
    if (!canPostIn(activeCommunityId)) return;

    composerLocked = false;
    composerReturnFocus = document.activeElement && document.activeElement.focus ? document.activeElement : null;

    var comm = communityById(activeCommunityId);
    document.getElementById('composer-title').textContent = 'Buat Topik Diskusi';
    document.getElementById('composer-desc').textContent =
      'Mulai pembahasan baru di ' + (comm ? comm.name : 'komunitas ini') + '.';
    document.getElementById('composer-submit').textContent = 'Terbitkan Topik';

    document.getElementById('topic-title-input').value = '';
    document.getElementById('topic-body-input').value = '';
    document.getElementById('topic-title-error').classList.add('hidden');
    document.getElementById('topic-body-error').classList.add('hidden');
    document.getElementById('composer-error').classList.add('hidden');
    paintComposerCounter();
    discussionBusy = false;
    document.getElementById('composer-submit').disabled = false;

    document.getElementById('composer-modal').classList.remove('hidden');
    document.getElementById('topic-title-input').focus();
  }

  function closeComposer() {
    var modal = document.getElementById('composer-modal');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    discussionBusy = false;

    /* Focus returns to the control that opened the composer. */
    if (composerReturnFocus) {
      composerReturnFocus.focus();
      composerReturnFocus = null;
    }
  }

  function paintComposerCounter() {
    var body = document.getElementById('topic-body-input');
    document.getElementById('topic-body-counter').textContent = body.value.length + '/' + BODY_LIMIT;
  }

  function submitComposer() {
    /* The composer stays locked after one submit so a double click cannot create
       two topics; it is released when the composer is opened again. */
    if (discussionBusy || composerLocked) return;

    var titleInput = document.getElementById('topic-title-input');
    var bodyInput = document.getElementById('topic-body-input');
    var title = titleInput.value.trim();
    var body = bodyInput.value.trim();
    var titleError = document.getElementById('topic-title-error');
    var bodyError = document.getElementById('topic-body-error');

    titleError.classList.add('hidden');
    bodyError.classList.add('hidden');
    document.getElementById('composer-error').classList.add('hidden');

    var invalid = false;
    if (!title) { titleError.textContent = 'Judul topik wajib diisi.'; titleError.classList.remove('hidden'); invalid = true; }
    if (!body) { bodyError.textContent = 'Isi diskusi wajib diisi.'; bodyError.classList.remove('hidden'); invalid = true; }
    if (invalid) return;

    composerLocked = true;

    if (!canPostIn(activeCommunityId)) {
      composerLocked = false;
      document.getElementById('composer-error').textContent = 'Masuk ke akun untuk membuat topik.';
      document.getElementById('composer-error').classList.remove('hidden');
      return;
    }

    discussionBusy = true;
    document.getElementById('composer-submit').disabled = true;
    submitServerTopic(title, body);
  }

  /* ---------------- replies ---------------- */

  function submitReply(event) {
    if (event) event.preventDefault();
    if (discussionBusy) return;

    var input = document.getElementById('reply-input');
    var error = document.getElementById('reply-error');
    var text = input.value.trim();
    error.classList.add('hidden');

    if (!text) {
      error.textContent = 'Tulis balasan terlebih dahulu.';
      error.classList.remove('hidden');
      return;
    }

    var topic = topicById(activeTopicId);
    if (!topic || !canPostIn(topic.communityId)) {
      error.textContent = 'Masuk ke akun untuk membalas diskusi ini.';
      error.classList.remove('hidden');
      return;
    }

    submitServerReply(topic, null, text, error, document.getElementById('reply-submit'));
  }

  /* ---------------- server writes ---------------- */

  /* The endpoint returns the canonical URL of the new topic; the page navigates there instead of guessing it. */
  function submitServerTopic(title, body) {
    var url = endpoint('topicStore', { community: activeCommunityId });
    var button = document.getElementById('composer-submit');
    var error = document.getElementById('composer-error');

    if (!url) {
      discussionBusy = false;
      composerLocked = false;
      button.disabled = false;
      error.textContent = 'Topik belum tersimpan. Coba lagi.';
      error.classList.remove('hidden');
      return;
    }

    requestJson(url, { method: 'POST', body: { title: title, body: body } })
      .then(function (response) {
        var target = response && response.data ? response.data.url : null;
        closeComposer();
        if (target) {
          window.location.assign(target);
          return;
        }
        window.location.reload();
      })
      .catch(function (failure) {
        discussionBusy = false;
        composerLocked = false;
        button.disabled = false;
        error.textContent = errorText(failure, 'Topik belum tersimpan. Coba lagi.');
        error.classList.remove('hidden');
      });
  }

  /* One reply or one comment reply. The page reloads on success so the server list stays authoritative. */
  function submitServerReply(topic, parentReference, body, errorElement, button) {
    var url = endpoint('replyStore', { community: topic.communityId, topic: topic.id });

    if (!url) {
      errorElement.textContent = 'Balasan belum terkirim. Coba lagi.';
      errorElement.classList.remove('hidden');
      return;
    }

    var payload = { body: body };
    if (parentReference) payload.parent = parentReference;

    discussionBusy = true;
    button.disabled = true;

    requestJson(url, { method: 'POST', body: payload })
      .then(function () {
        window.location.reload();
      })
      .catch(function (failure) {
        discussionBusy = false;
        button.disabled = false;
        errorElement.textContent = errorText(failure, 'Balasan belum terkirim. Coba lagi.');
        errorElement.classList.remove('hidden');
      });
  }

  /* ---------------- reporting ---------------- */

  function buildReportReasons() {
    var wrap = document.getElementById('discussion-report-reasons');
    if (!wrap || wrap.children.length) return;

    DISCUSSION_REASONS.forEach(function (reason) {
      var label = document.createElement('label');
      label.className = 'flex cursor-pointer items-start gap-2.5 rounded-lg px-2 py-2 hover:bg-surface-neutral';
      var input = document.createElement('input');
      input.type = 'radio';
      input.name = 'discussion-report-reason';
      input.value = reason.id;
      input.className = 'mt-0.5 h-4 w-4 accent-primary';
      var text = document.createElement('span');
      text.className = 'text-[13.5px] leading-snug text-ink-body';
      text.textContent = reason.label;
      label.appendChild(input);
      label.appendChild(text);
      wrap.appendChild(label);
    });
  }

  function openReport(item, kind) {
    if (!currentAccount()) {
      showFlash('Masuk ke akun untuk melaporkan konten ini.', 'info');
      return;
    }

    buildReportReasons();
    reportTarget = { item: item, kind: kind };

    document.getElementById('discussion-report-target').textContent =
      (kind === 'topic' ? 'Topik: ' : 'Balasan dari ') + (kind === 'topic' ? item.title : item.authorName);
    document.getElementById('discussion-report-excerpt').textContent = item.body;
    document.getElementById('discussion-report-details').value = '';
    document.getElementById('discussion-report-counter').textContent = '0/500';
    document.getElementById('discussion-report-error').classList.add('hidden');
    document.getElementById('discussion-report-details-label').textContent = 'Keterangan tambahan (opsional)';

    var checked = document.querySelector('#discussion-report-reasons input:checked');
    if (checked) checked.checked = false;

    document.getElementById('discussion-report-submit').disabled = false;

    document.getElementById('discussion-report-modal').classList.remove('hidden');
    var first = document.querySelector('#discussion-report-reasons input');
    if (first) first.focus();
  }

  function closeReport() {
    var modal = document.getElementById('discussion-report-modal');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    reportTarget = null;
  }

  function submitReport() {
    if (!reportTarget) { closeReport(); return; }

    var picked = document.querySelector('#discussion-report-reasons input:checked');
    var details = document.getElementById('discussion-report-details').value.trim();
    var error = document.getElementById('discussion-report-error');
    error.classList.add('hidden');

    if (!picked) {
      error.textContent = 'Pilih alasan pelaporan terlebih dahulu.';
      error.classList.remove('hidden');
      return;
    }

    if (picked.value === 'other' && !details) {
      error.textContent = 'Keterangan wajib diisi untuk alasan lainnya.';
      error.classList.remove('hidden');
      return;
    }

    submitServerReport(picked.value, details, error);
  }

  /* ---------------- server writes ---------------- */

  /* A report is the only write an account needs no membership for: the endpoint records it and returns the
     message the page shows. */
  function submitServerReport(reasonId, details, errorElement) {
    var target = reportTarget;
    var community = target.item.communityId || activeCommunityId;
    var url = target.kind === 'topic'
      ? endpoint('topicReport', { community: community, topic: target.item.id })
      : endpoint('replyReport', { community: community, topic: target.item.topicId, reply: target.item.id });

    if (!url) {
      errorElement.textContent = 'Laporan tidak dapat dikirim.';
      errorElement.classList.remove('hidden');
      return;
    }

    var button = document.getElementById('discussion-report-submit');
    var payload = { reason: reasonId };
    if (details) payload.details = details;

    button.disabled = true;

    requestJson(url, { method: 'POST', body: payload })
      .then(function (response) {
        closeReport();
        announceServerMessage(response, 'Laporan terkirim dan menunggu peninjauan moderator.');
      })
      .catch(function (failure) {
        button.disabled = false;
        errorElement.textContent = errorText(failure, 'Laporan belum terkirim. Coba lagi.');
        errorElement.classList.remove('hidden');
      });
  }

  /* ---------------- wiring ---------------- */

  function bootDiscussion() {
    document.getElementById('btn-room-back').addEventListener('click', function () {
      if (activeCommunityId) openProfile(activeCommunityId);
    });
    document.getElementById('btn-reply-back').addEventListener('click', closeReplyView);
    document.getElementById('reply-view-form').addEventListener('submit', submitReplyView);
    document.getElementById('reply-view-input').addEventListener('input', function () {
      if (this.value.length > REPLY_LIMIT) this.value = this.value.slice(0, REPLY_LIMIT);
      document.getElementById('reply-view-counter').textContent = this.value.length + '/' + REPLY_LIMIT;
      document.getElementById('reply-view-error').classList.add('hidden');
    });

    document.getElementById('btn-topic-back').addEventListener('click', function () {
      if (activeCommunityId) openRoom(activeCommunityId);
    });
    document.getElementById('btn-new-topic').addEventListener('click', function () {
      if (this.disabled) return;
      openComposer();
    });
    document.getElementById('btn-empty-new-topic').addEventListener('click', function () {
      if (this.disabled) return;
      openComposer();
    });
    document.getElementById('btn-open-room-inline').addEventListener('click', function () {
      if (profileId) openRoom(profileId);
    });
    document.getElementById('sort-newest').addEventListener('click', function () { topicSort = 'newest'; renderRoom(); });
    document.getElementById('sort-last-activity').addEventListener('click', function () { topicSort = 'last-activity'; renderRoom(); });

    document.getElementById('composer-cancel').addEventListener('click', closeComposer);
    document.getElementById('composer-scrim').addEventListener('click', closeComposer);
    document.getElementById('composer-submit').addEventListener('click', submitComposer);
    document.getElementById('topic-body-input').addEventListener('input', paintComposerCounter);

    document.getElementById('reply-form').addEventListener('submit', submitReply);
    document.getElementById('reply-input').addEventListener('input', function () {
      if (this.value.length > REPLY_LIMIT) this.value = this.value.slice(0, REPLY_LIMIT);
      document.getElementById('reply-counter').textContent = this.value.length + '/' + REPLY_LIMIT;
      document.getElementById('reply-error').classList.add('hidden');
    });

    document.getElementById('discussion-report-cancel').addEventListener('click', closeReport);
    document.getElementById('discussion-report-scrim').addEventListener('click', closeReport);
    document.getElementById('discussion-report-submit').addEventListener('click', submitReport);
    document.getElementById('discussion-report-reasons').addEventListener('change', function (event) {
      var label = document.getElementById('discussion-report-details-label');
      label.textContent = event.target.value === 'other' ? 'Keterangan tambahan (wajib)' : 'Keterangan tambahan (opsional)';
      document.getElementById('discussion-report-error').classList.add('hidden');
    });
    document.getElementById('discussion-report-details').addEventListener('input', function () {
      if (this.value.length > 500) this.value = this.value.slice(0, 500);
      document.getElementById('discussion-report-counter').textContent = this.value.length + '/500';
    });

    document.addEventListener('click', function (event) {
      var target = event.target;
      if (!target || !target.closest) return;
      if (target.closest('#content-menu')) return;
      closeContentMenu();
    });

    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      closeContentMenu();
      closeComposer();
      closeReport();
    });

    var params = new URLSearchParams(window.location.search);
    var topicParam = params.get('topik');
    var replyParam = params.get('balas');

    if (replyParam) {
      /* Reply deep link: resolve the parent reply first so the right topic opens. */
      var parentReply = serverReplies.filter(function (reply) { return reply.id === replyParam; })[0] || null;
      var parentTopic = parentReply ? topicById(parentReply.topicId) : null;

      if (parentReply && parentTopic) {
        activeCommunityId = parentTopic.communityId;
        openTopic(parentTopic.id);
        openReplyView(parentReply.id);
      } else {
        activeReplyParentId = null;
        document.getElementById('reply-parent-card').classList.add('hidden');
        document.getElementById('reply-parent-unavailable').classList.remove('hidden');
        document.getElementById('reply-view-form').classList.add('hidden');
        document.getElementById('reply-view-restricted').classList.add('hidden');
        showView('reply');
      }
    } else if (topicParam) {
      var topic = topicById(topicParam);
      if (topic) {
        activeCommunityId = topic.communityId;
        openTopic(topic.id);
      } else {
        openTopic(topicParam);
      }
    }
    /* `?komunitas=` is handled by the earlier init block and opens the profile. */
  }


  /* ---------- router: cross-page actions become real navigations ---------- */
  /* The source switches views in place. Here each open*() that would leave the current page navigates instead,
     and only paints when the page is booting (its own initial render) or when the target lives on this page. */
  var paintView = showView;

  function communityPath(suffix) {
    var base = String(CORE.directoryUrl || '/komunitas').replace(/\/$/, '');
    var community = activeCommunityId || (typeof profileId !== 'undefined' ? profileId : null) || cfg.communityId;
    if (!community) return null;
    return base + '/' + encodeURIComponent(community) + (suffix || '');
  }

  function go(path) {
    if (CORE.booting || !path) return false;
    window.location.href = path;
    return true;
  }

  /* The source wrote `?topik=<id>` into the reply-count link and intercepted the click. With real pages that href
     would point at the room again, so the href is rewritten to the topic path; the click still goes through
     openTopic(), which navigates to the same place. */
  var sourceBuildTopicRow = buildTopicRow;
  buildTopicRow = function (topic) {
    var row = sourceBuildTopicRow(topic);
    var link = row.querySelector("a[aria-label*='balasan']");
    if (link) link.setAttribute('href', communityPathFor(topic.communityId, '/diskusi/' + encodeURIComponent(topic.id)));
    return row;
  };

  var paintOpenProfile = openProfile;
  openProfile = function (communityId, trigger) {
    var base = String(CORE.directoryUrl || '/komunitas').replace(/\/$/, '');
    if (go(communityId ? base + '/' + encodeURIComponent(communityId) : null)) return;
    paintOpenProfile(communityId, trigger);
  };

  var paintOpenRoom = openRoom;
  openRoom = function (communityId) {
    if (go(communityId ? communityPathFor(communityId, '/diskusi') : null)) return;
    paintOpenRoom(communityId);
  };

  var paintOpenTopic = openTopic;
  openTopic = function (topicId) {
    var community = activeCommunityId || cfg.communityId;
    if (go(community && topicId ? communityPathFor(community, '/diskusi/' + encodeURIComponent(topicId)) : null)) return;
    paintOpenTopic(topicId);
  };

  var paintOpenReplyView = openReplyView;
  openReplyView = function (replyId) {
    var community = activeCommunityId || cfg.communityId;
    var topic = activeTopicId || cfg.topicId;
    if (go(community && topic && replyId ? communityPathFor(community, '/diskusi/' + encodeURIComponent(topic) + '/balas/' + encodeURIComponent(replyId)) : null)) return;
    paintOpenReplyView(replyId);
  };

  function communityPathFor(communityId, suffix) {
    var base = String(CORE.directoryUrl || '/komunitas').replace(/\/$/, '');
    return base + '/' + encodeURIComponent(communityId) + suffix;
  }

  /* The SPA boot wired every control in one file; a single page only owns some of them, so missing ids are
     tolerated while the boot runs and the real lookup is restored immediately afterwards. */
  function tolerateMissing(fn) {
    var real = document.getElementById;
    var stub = document.createElement('div');
    document.getElementById = function (id) { return real.call(document, id) || stub; };
    try { fn(); } finally { document.getElementById = real; }
  }

  tolerateMissing(bootDiscovery);
  tolerateMissing(bootDiscussion);

  /* ---------- page boot ---------- */
  if (CORE.page === 'profile' && cfg.communityId) {
    openProfile(cfg.communityId);
  } else if (CORE.page === 'room' && cfg.communityId) {
    openRoom(cfg.communityId);
  } else if (CORE.page === 'topic' && cfg.topicId) {
    if (cfg.communityId) activeCommunityId = cfg.communityId;
    openTopic(cfg.topicId);
  } else if (CORE.page === 'reply' && cfg.topicId) {
    if (cfg.communityId) activeCommunityId = cfg.communityId;
    openTopic(cfg.topicId);
    if (cfg.replyId) openReplyView(cfg.replyId);
    else {
      activeReplyParentId = null;
      var card = document.getElementById('reply-parent-card');
      var unavailable = document.getElementById('reply-parent-unavailable');
      var form = document.getElementById('reply-view-form');
      var restricted = document.getElementById('reply-view-restricted');
      if (card) card.classList.add('hidden');
      if (unavailable) unavailable.classList.remove('hidden');
      if (form) form.classList.add('hidden');
      if (restricted) restricted.classList.add('hidden');
      showView('reply');
    }
  } else {
    paintView('explore');
  }

  CORE.booting = false;

  /* Re-navigating to the same view (e.g. Back to the topic you are already on) must still repaint, so the
     browse entries that call showView on a hidden target keep working after the boot flag is cleared. */
  /* The prototype markup calls these from inline handlers; ES modules are scoped, so publish them. */
  Object.assign(window, { handleSearchInput: handleSearchInput, resetSearchState: resetSearchState, selectFilter: selectFilter });

  window.IkapiCommunity = {
    page: CORE.page,
    refresh: function () {
      if (CORE.page === 'topic' && cfg.topicId) openTopic(cfg.topicId);
      else if (CORE.page === 'room' && cfg.communityId) openRoom(cfg.communityId);
      else if (CORE.page === 'profile' && cfg.communityId) openProfile(cfg.communityId);
      else paintView('explore');
    },
  };
}
