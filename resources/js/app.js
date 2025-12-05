import Alpine from 'alpinejs';
import Sortable from 'sortablejs';


// Make Sortable available globally
window.Sortable = Sortable;

// Make PDF libraries available globally

// Register Alpine data for form builder sortable functionality
document.addEventListener('alpine:init', () => {
    // Sortable sections
    Alpine.data('sortableSections', () => ({
        init() {
            new Sortable(this.$el, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    const newOrder = Array.from(this.$el.children).map((el) => {
                        return parseInt(el.dataset.sectionIndex);
                    });
                    this.$wire.updateSectionOrder(newOrder);
                }
            });
        }
    }));
    
    // Sortable fields (within sections only)
    Alpine.data('sortableFields', () => ({
        init() {
            new Sortable(this.$el, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    const sectionIndex = parseInt(evt.from.closest('[data-section-index]').dataset.sectionIndex);
                    const newOrder = Array.from(evt.from.children)
                        .filter(el => el.dataset.fieldIndex)
                        .map((el) => {
                            return parseInt(el.dataset.fieldIndex);
                        });
                    this.$wire.updateFieldOrder(sectionIndex, newOrder);
                }
            });
        }
    }));
});

// Initialize Alpine.js
window.Alpine = Alpine;
Alpine.start();
