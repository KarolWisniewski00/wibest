function scrollContainers(element) {
    const containers = [];
    for (let parent = element?.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
        const { overflowX, overflowY } = getComputedStyle(parent);
        if (parent !== document.scrollingElement && [overflowX, overflowY].some(value => /auto|scroll|overlay/.test(value))) {
            containers.push(parent);
        }
    }
    return [...containers, document.scrollingElement];
}

export function captureReadPosition(element, fallback) {
    const containers = scrollContainers(element ?? fallback);
    return {
        positions: containers.map(container => [container.scrollLeft, container.scrollTop]),
        offset: element ? element.getBoundingClientRect().top : null,
    };
}

export function restoreReadPosition(state, element, fallback) {
    if (!state) return;
    const containers = scrollContainers(element ?? fallback);
    const rootPosition = state.positions.at(-1);
    containers.forEach((container, index) => {
        const position = container === document.scrollingElement ? rootPosition : state.positions[index];
        if (position) container.scrollTo({ left: position[0], top: position[1], behavior: 'instant' });
    });
    if (element && state.offset !== null) {
        const scrollable = containers.find(container => container.scrollHeight > container.clientHeight);
        scrollable?.scrollBy({ top: element.getBoundingClientRect().top - state.offset, behavior: 'instant' });
    }
}
