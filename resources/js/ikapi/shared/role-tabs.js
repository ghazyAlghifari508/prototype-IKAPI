// Pembeli / Penerbit tabs: a sliding highlight and a direction-aware entrance for the content that changes.
// Purely visual. It never decides the role: the pages keep their own setRole() and call these helpers.

const reduceMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Adds the sliding pill behind the tabs of one tablist and returns { move }.
 * `move()` glides it to the tab that is currently aria-selected.
 */
export function initRoleTabs(list) {
    if (!list) return { move: function () {} };

    const indicator = document.createElement('span');
    indicator.className = 'role-tab-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    list.appendChild(indicator);

    function place(animate) {
        const active = list.querySelector('[role="tab"][aria-selected="true"]');
        if (!active) return;

        indicator.style.transition = animate && !reduceMotion() ? '' : 'none';
        indicator.style.width = active.offsetWidth + 'px';
        indicator.style.transform = 'translateX(' + active.offsetLeft + 'px)';

        if (!animate) {
            // let the browser apply the un-animated position before transitions are switched back on
            void indicator.offsetWidth;
            indicator.style.transition = '';
        }
    }

    place(false);
    list.setAttribute('data-role-tabs-ready', '');

    if (typeof ResizeObserver === 'function') new ResizeObserver(function () { place(false); }).observe(list);
    window.addEventListener('resize', function () { place(false); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { place(false); });

    return { move: function () { place(true); } };
}

/**
 * Eases elements in from the side the person moved towards: `direction` > 0 enters from the right (towards
 * Penerbit), < 0 from the left (back to Pembeli). Elements are staggered a little, in the order given.
 */
export function playRoleSwap(elements, direction) {
    if (reduceMotion()) return;

    elements.forEach(function (el, index) {
        if (!el) return;

        el.classList.remove('role-swap-left', 'role-swap-right');

        // A hidden element never fires "animationend", so it must not be given the class at all.
        if (el.offsetParent === null) return;

        el.style.setProperty('--role-swap-delay', index * 45 + 'ms');
        void el.offsetWidth; // restart the animation even if the same class was applied a moment ago
        el.classList.add(direction > 0 ? 'role-swap-right' : 'role-swap-left');

        el.addEventListener('animationend', function done() {
            el.classList.remove('role-swap-left', 'role-swap-right');
            el.removeEventListener('animationend', done);
        });
    });
}
