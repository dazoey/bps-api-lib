import type { DirectiveBinding } from 'vue';

interface TooltipElement extends HTMLElement {
	_tooltipCleanup?: () => void;
}

export const tooltipDirective = {
	mounted(el: TooltipElement, binding: DirectiveBinding<string>) {
		let tooltipEl: HTMLDivElement | null = null;
		let showTimeout: number | null = null;

		const findScrollableParent = (element: HTMLElement): HTMLElement | null => {
			let parent = element.parentElement;
			while (parent) {
				const style = window.getComputedStyle(parent);
				if (style.overflowY === 'auto' || style.overflowY === 'scroll') {
					return parent;
				}
				parent = parent.parentElement;
			}
			return null;
		};

		const scrollableParent = findScrollableParent(el);

		const updatePosition = () => {
			if (!tooltipEl) return;

			const rect = el.getBoundingClientRect();
			const ttRect = tooltipEl.getBoundingClientRect();
			const scrollX = window.scrollX || window.pageXOffset;
			let scrollY = window.scrollY || window.pageYOffset;

			// Adjust for scrollable parent
			if (scrollableParent) {
				scrollY -= scrollableParent.scrollTop;
			}

			// Default placement: above the element
			let placement = binding.modifiers.bottom
				? 'bottom'
				: binding.modifiers.left
				? 'left'
				: binding.modifiers.right
				? 'right'
				: 'top';

			let top = 0;
			let left = 0;

			// Calculate position based on placement
			if (placement === 'top') {
				left = rect.left + scrollX + rect.width / 2 - ttRect.width / 2;
				top = rect.top + scrollY - ttRect.height - 6;
			} else if (placement === 'bottom') {
				left = rect.left + scrollX + rect.width / 2 - ttRect.width / 2;
				top = rect.top + scrollY + rect.height + 6;
			} else if (placement === 'left') {
				left = rect.left + scrollX - ttRect.width - 6;
				top = rect.top + scrollY + rect.height / 2 - ttRect.height / 2;
			} else if (placement === 'right') {
				left = rect.left + scrollX + rect.width + 6;
				top = rect.top + scrollY + rect.height / 2 - ttRect.height / 2;
			}

			// Keep tooltip within viewport
			const padding = 10;
			const maxLeft = window.innerWidth + scrollX - ttRect.width - padding;
			const minLeft = scrollX + padding;
			const maxTop = window.innerHeight + scrollY - ttRect.height - padding;
			const minTop = scrollY + padding;

			left = Math.max(minLeft, Math.min(left, maxLeft));
			top = Math.max(minTop, Math.min(top, maxTop));

			tooltipEl.style.left = `${left}px`;
			tooltipEl.style.top = `${top}px`;
			tooltipEl.style.opacity = '1';
		};

		const show = () => {
			const text = binding.value;
			if (!text) return;

			// Create tooltip container
			tooltipEl = document.createElement('div');
			tooltipEl.textContent = text;
			tooltipEl.style.position = 'absolute';
			tooltipEl.style.background = '#1f2937'; // Tailwind gray-800
			tooltipEl.style.color = '#f9fafb'; // Tailwind gray-50
			tooltipEl.style.padding = '0.25rem 0.5rem';
			tooltipEl.style.borderRadius = '0.375rem';
			tooltipEl.style.fontSize = '0.875rem';
			tooltipEl.style.zIndex = '9999';
			tooltipEl.style.whiteSpace = 'pre-wrap';
			tooltipEl.style.maxWidth = '16rem';
			tooltipEl.style.opacity = '0';
			tooltipEl.style.transition = 'opacity 0.2s ease-in-out';

			document.body.appendChild(tooltipEl);

			// Update position after DOM insertion
			setTimeout(updatePosition, 0);

			// Update position on scroll or resize
			const onScrollOrResize = () => {
				if (tooltipEl) updatePosition();
			};
			window.addEventListener('scroll', onScrollOrResize);
			window.addEventListener('resize', onScrollOrResize);
			if (scrollableParent) {
				scrollableParent.addEventListener('scroll', onScrollOrResize);
			}

			// Store cleanup for scroll/resize listeners
			el._tooltipCleanup = () => {
				el.removeEventListener('mouseenter', show);
				el.removeEventListener('mouseleave', hide);
				window.removeEventListener('scroll', onScrollOrResize);
				window.removeEventListener('resize', onScrollOrResize);
				if (scrollableParent) {
					scrollableParent.removeEventListener('scroll', onScrollOrResize);
				}
			};
		};

		const hide = () => {
			if (tooltipEl) {
				tooltipEl.style.opacity = '0';
				setTimeout(() => {
					if (tooltipEl) {
						document.body.removeChild(tooltipEl);
						tooltipEl = null;
					}
				}, 200); // Match transition duration
			}
		};

		const delayedShow = () => {
			showTimeout = setTimeout(show, 100); // 200ms delay
		};

		const cancelShow = () => {
			if (showTimeout) {
				clearTimeout(showTimeout);
				showTimeout = null;
			}
		};

		el.addEventListener('mouseenter', delayedShow);
		el.addEventListener('mouseleave', () => {
			cancelShow();
			hide();
		});
	},
	unmounted(el: TooltipElement) {
		el._tooltipCleanup && el._tooltipCleanup();
	},
};
