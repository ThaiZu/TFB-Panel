function slideToggle(t,e,o){0===t.clientHeight?j(t,e,o,!0):j(t,e,o)}function slideUp(t,e,o){j(t,e,o)}function slideDown(t,e,o){j(t,e,o,!0)}function j(t,e,o,i){void 0===e&&(e=400),void 0===i&&(i=!1),t.style.overflow="hidden",i&&(t.style.display="block");var p,l=window.getComputedStyle(t),n=parseFloat(l.getPropertyValue("height")),a=parseFloat(l.getPropertyValue("padding-top")),s=parseFloat(l.getPropertyValue("padding-bottom")),r=parseFloat(l.getPropertyValue("margin-top")),d=parseFloat(l.getPropertyValue("margin-bottom")),g=n/e,y=a/e,m=s/e,u=r/e,h=d/e;window.requestAnimationFrame(function l(x){void 0===p&&(p=x);var f=x-p;i?(t.style.height=g*f+"px",t.style.paddingTop=y*f+"px",t.style.paddingBottom=m*f+"px",t.style.marginTop=u*f+"px",t.style.marginBottom=h*f+"px"):(t.style.height=n-g*f+"px",t.style.paddingTop=a-y*f+"px",t.style.paddingBottom=s-m*f+"px",t.style.marginTop=r-u*f+"px",t.style.marginBottom=d-h*f+"px"),f>=e?(t.style.height="",t.style.paddingTop="",t.style.paddingBottom="",t.style.marginTop="",t.style.marginBottom="",t.style.overflow="",i||(t.style.display="none"),"function"==typeof o&&o()):window.requestAnimationFrame(l)})}

const sidebarItems = Array.from(document.querySelectorAll('#sidebar .sidebar-item.has-sub'));
const navStorageKey = 'fb-sidebar-open-section';
const recentStorageKey = 'fb-sidebar-recent-pages';

function setSubmenuState(item, open) {
    const submenu = item.querySelector(':scope > .submenu');
    const link = item.querySelector(':scope > .sidebar-link');
    if (!submenu || !link) return;

    submenu.classList.toggle('active', open);
    submenu.style.display = open ? 'block' : 'none';
    link.setAttribute('aria-expanded', open ? 'true' : 'false');
    item.classList.toggle('active', open);
}

function closeOtherTopSections(currentItem) {
    sidebarItems
        .filter(item => item.parentElement?.classList.contains('menu') && item !== currentItem)
        .forEach(item => setSubmenuState(item, false));
}

function openParents(link) {
    let item = link.closest('.sidebar-item, .submenu-item');
    while (item) {
        const parentSubmenu = item.parentElement?.closest('.sidebar-item.has-sub');
        if (parentSubmenu) {
            setSubmenuState(parentSubmenu, true);
            if (parentSubmenu.parentElement?.classList.contains('menu')) {
                closeOtherTopSections(parentSubmenu);
                try { localStorage.setItem(navStorageKey, parentSubmenu.dataset.navLabel || ''); } catch (error) {}
            }
        }
        item = parentSubmenu;
    }
}

function normalizePath(path) {
    return (path || '').replace(/\/+$/, '') || '/';
}

function markCurrentPage() {
    const currentPath = normalizePath(window.location.pathname.replace(/^\/panel(?=\/|$)/, ''));
    let bestLink = null;
    document.querySelectorAll('#sidebar a[data-nav-url]').forEach(link => {
        const navUrl = normalizePath(link.dataset.navUrl || '');
        if (!navUrl || navUrl === '#') return;
        const exact = currentPath === navUrl;
        const nested = navUrl !== '/' && currentPath.startsWith(navUrl + '/');
        if ((exact || nested) && (!bestLink || navUrl.length > normalizePath(bestLink.dataset.navUrl).length)) {
            bestLink = link;
        }
    });

    if (!bestLink) return false;

    bestLink.setAttribute('aria-current', 'page');
    bestLink.closest('li')?.classList.add('active');
    openParents(bestLink);
    return true;
}

function restoreLastOpenSection() {
    let saved = '';
    try { saved = localStorage.getItem(navStorageKey) || ''; } catch (error) {}
    if (!saved) return;

    const section = sidebarItems.find(item => item.parentElement?.classList.contains('menu') && item.dataset.navLabel === saved);
    if (section) {
        closeOtherTopSections(section);
        setSubmenuState(section, true);
    }
}

function rememberRecentPage() {
    const current = document.querySelector('#sidebar a[aria-current="page"]');
    if (!current) return;

    const item = {
        label: current.textContent.trim(),
        url: current.getAttribute('href')
    };

    try {
        const recent = JSON.parse(localStorage.getItem(recentStorageKey) || '[]')
            .filter(entry => entry.url !== item.url);
        recent.unshift(item);
        localStorage.setItem(recentStorageKey, JSON.stringify(recent.slice(0, 4)));
    } catch (error) {}
}

function renderRecentPages() {
    const container = document.getElementById('fb-recent-nav');
    if (!container) return;

    let recent = [];
    try { recent = JSON.parse(localStorage.getItem(recentStorageKey) || '[]'); } catch (error) {}
    if (!Array.isArray(recent) || recent.length === 0) return;

    recent.slice(0, 4).forEach(entry => {
        if (!entry.url || !entry.label) return;
        const li = document.createElement('li');
        li.className = 'submenu-item';
        const a = document.createElement('a');
        a.className = 'sidebar-link';
        a.href = entry.url;
        a.textContent = entry.label;
        li.appendChild(a);
        container.appendChild(li);
    });
    container.hidden = container.querySelectorAll('a').length === 0;
}

sidebarItems.forEach(sidebarItem => {
    setSubmenuState(sidebarItem, false);
    const trigger = sidebarItem.querySelector(':scope > .sidebar-link');
    trigger?.addEventListener('click', function(e) {
        const hasStartPage = trigger.dataset.navUrl;
        if (hasStartPage) return;

        e.preventDefault();
        const isTopLevel = sidebarItem.parentElement?.classList.contains('menu');
        const shouldOpen = !sidebarItem.querySelector(':scope > .submenu')?.classList.contains('active');
        if (isTopLevel) closeOtherTopSections(sidebarItem);
        setSubmenuState(sidebarItem, shouldOpen);
        if (isTopLevel && shouldOpen) {
            try { localStorage.setItem(navStorageKey, sidebarItem.dataset.navLabel || ''); } catch (error) {}
        }
    });
});

if (!markCurrentPage()) {
    restoreLastOpenSection();
}
rememberRecentPage();
renderRecentPages();

window.addEventListener('DOMContentLoaded', (event) => {
    var w = window.innerWidth;
    if(w < 1200) {
        document.getElementById('sidebar').classList.remove('active');
    }
});
window.addEventListener('resize', (event) => {
    var w = window.innerWidth;
    if(w < 1200) {
        document.getElementById('sidebar').classList.remove('active');
    }else{
        document.getElementById('sidebar').classList.add('active');
    }
});

document.querySelector('.burger-btn').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('active');
})
document.querySelector('.sidebar-hide').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('active');

})


// Perfect Scrollbar Init
if(typeof PerfectScrollbar == 'function') {
    const container = document.querySelector(".sidebar-wrapper");
    const ps = new PerfectScrollbar(container, {
        wheelPropagation: false
    });
}

// Scroll into active sidebar
document.querySelector('.sidebar-item.active')?.scrollIntoView(false)
