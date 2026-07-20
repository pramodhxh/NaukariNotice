<section class="nn-home-hero">
    <div class="nn-hero-glow nn-hero-glow-one"></div>
    <div class="nn-hero-glow nn-hero-glow-two"></div>

    <div class="container">
        <div class="nn-hero-content">
            <div class="nn-hero-kicker">
                <i class="bi bi-broadcast-pin"></i>
                Trusted Government Job Updates
            </div>

            <h1>Latest Government Jobs 2026</h1>

            <p>
                Government jobs, results, admit cards, answer keys, syllabus and
                exam updates - all in one place.
            </p>

            <div class="nn-hero-search-wrap">
            <form
                action="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/search.php', ENT_QUOTES, 'UTF-8') ?>"
                method="GET"
                class="nn-hero-search"
                role="search"
            >
                <i class="bi bi-search nn-search-icon" aria-hidden="true"></i>

                <input
                    type="search"
                    name="q"
                    id="nnHeroSearchInput"
                    autocomplete="off"
                    aria-controls="nnSearchSuggestions"
                    class="form-control"
                    placeholder="Search job, department, exam or qualification..."
                    aria-label="Search government jobs"
                    required
                >

                <button class="btn nn-search-button" type="submit">
                    Search Jobs
                </button>
            </form>
            <div id="nnSearchSuggestions" class="nn-search-suggestions" role="listbox" hidden></div>
            </div>

            <div class="nn-hero-shortcuts" aria-label="Popular sections">
                <a href="jobs.php"><i class="bi bi-briefcase-fill"></i>Latest Jobs</a>
                <a href="results.php"><i class="bi bi-trophy-fill"></i>Results</a>
                <a href="admit-card.php"><i class="bi bi-person-vcard-fill"></i>Admit Cards</a>
                <a href="answer-keys.php"><i class="bi bi-key-fill"></i>Answer Keys</a>
                <a href="syllabus.php"><i class="bi bi-journal-bookmark-fill"></i>Syllabus</a>
                <a href="private-jobs.php"><i class="bi bi-building-check"></i>Private Jobs</a>
            </div>

            <div class="nn-hero-trust">
                <span><i class="bi bi-check-circle-fill"></i> Official links</span>
                <span><i class="bi bi-check-circle-fill"></i> Fast updates</span>
                <span><i class="bi bi-check-circle-fill"></i> Mobile accessible</span>
            </div>
        </div>
    </div>
</section>
