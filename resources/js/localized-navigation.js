// The only AJAX page identities that previously depended on exact URL paths.
// Legacy bookmarks remain valid, including their filter parameters.
export function navigationPage(url) {
    const path = url.pathname.replace(/\/+$/, '');
    const pages = {
        '/lt/dashboard': '/lt/pradzia',
        '/lt/progress': '/lt/pazanga',
        '/lt/plans': `/lt/planai/${({ goals: 'tikslai', tasks: 'uzduotys', habits: 'iprociai' })[url.searchParams.get('tab') || 'goals'] || 'tikslai'}`,
    };
    if (path === '/en/plans') return `${path}#${url.searchParams.get('tab') || 'goals'}`;
    return pages[path] || path;
}

export function sameNavigationPage(a, b) {
    return a.origin === b.origin && navigationPage(a) === navigationPage(b);
}

export function isHabitsPage(url) {
    return navigationPage(url) === '/lt/planai/iprociai' || navigationPage(url) === '/en/plans#habits';
}
