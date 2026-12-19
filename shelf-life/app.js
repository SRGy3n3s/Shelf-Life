// public/js/app.js
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('liveSearch');
    const mediaGrid   = document.getElementById('mediaGrid');
    const mediaCards  = Array.from(document.querySelectorAll('.media-card'));

    // Store original order so clearing the search restores the initial list
    mediaCards.forEach((card, index) => {
        card.dataset.originalIndex = index;
    });

    function scoreTitle(title, query) {
        if (!query) return 1;
        if (title === query) return 100;          // Exact full title match
        if (title.startsWith(query)) return 75;   // Starts with query (e.g., series prefix)
        if (title.includes(query)) return 50;     // Contains query anywhere
        return 0;                                 // No match
    }

    if (searchInput && mediaGrid) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().replace(/\s+/g, ' ').trim();

            if (!query) {
                // Restore original order and show all cards
                mediaCards
                    .sort((a, b) => Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex))
                    .forEach(card => {
                        card.style.display = '';
                        mediaGrid.appendChild(card);
                    });
                return;
            }

            // Check if any card matches the entire entered title
            const exactMatches = mediaCards.filter(card => {
                const title = (card.getAttribute('data-title') || '').toLowerCase().replace(/\s+/g, ' ').trim();
                return title === query;
            });

            if (exactMatches.length > 0) {
                mediaCards.forEach(card => {
                    const isExact = exactMatches.includes(card);
                    card.style.display = isExact ? '' : 'none';
                    if (isExact) {
                        mediaGrid.appendChild(card);
                    }
                });
                return;
            }

            // Otherwise, sort matching cards to the top by relevance and hide non-matches
            const rankedCards = [...mediaCards].sort((a, b) => {
                const titleA = (a.getAttribute('data-title') || '').toLowerCase().replace(/\s+/g, ' ').trim();
                const titleB = (b.getAttribute('data-title') || '').toLowerCase().replace(/\s+/g, ' ').trim();
                const scoreDiff = scoreTitle(titleB, query) - scoreTitle(titleA, query);
                if (scoreDiff !== 0) return scoreDiff;
                return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
            });

            rankedCards.forEach(card => {
                const title = (card.getAttribute('data-title') || '').toLowerCase().replace(/\s+/g, ' ').trim();
                const matches = title.includes(query);
                card.style.display = matches ? '' : 'none';
                if (matches) {
                    mediaGrid.appendChild(card);
                }
            });
        });
    }
});

    // 2. DELETE CONFIRMATION DIALOG
    const deleteForms = document.querySelectorAll('.delete-form');
    deleteForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            const confirmed = confirm('Are you sure you want to remove this item from your Shelf Life?');
            if (!confirmed) {
                e.preventDefault(); // Stop form submission
            }
        });
    });

    // 3. CLIENT-SIDE FORM VALIDATION (Registration & Media Forms)
    const authForm = document.getElementById('authForm');
    if (authForm) {
        authForm.addEventListener('submit', (e) => {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (username.length < 3) {
                alert('Username must be at least 3 characters long.');
                e.preventDefault();
            } else if (password.length < 6) {
                alert('Password must be at least 6 characters long.');
                e.preventDefault();
            }
        });
    }
});