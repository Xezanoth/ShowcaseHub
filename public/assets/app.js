(() => {
    const root = document.documentElement;
    const savedTheme = localStorage.getItem('showcasehub-theme');
    if (savedTheme === 'light') root.dataset.theme = 'light';

    document.querySelector('.theme-toggle')?.addEventListener('click', () => {
        const light = root.dataset.theme !== 'light';
        if (light) {
            root.dataset.theme = 'light';
            localStorage.setItem('showcasehub-theme', 'light');
        } else {
            delete root.dataset.theme;
            localStorage.setItem('showcasehub-theme', 'dark');
        }
    });

    let activeDeleteForm = null;
    let deleteDialog = null;

    const getDeleteDialog = () => {
        if (deleteDialog) return deleteDialog;
        deleteDialog = document.createElement('dialog');
        deleteDialog.className = 'delete-dialog';
        deleteDialog.setAttribute('aria-labelledby', 'delete-dialog-title');
        deleteDialog.setAttribute('aria-describedby', 'delete-dialog-description');
        deleteDialog.innerHTML = `
            <div class="delete-dialog-content">
                <div class="delete-dialog-icon" aria-hidden="true">!</div>
                <p class="delete-dialog-eyebrow">DANGER ZONE</p>
                <h2 id="delete-dialog-title">Delete this item?</h2>
                <p class="delete-dialog-description" id="delete-dialog-description"></p>
                <label class="delete-dialog-label" for="delete-dialog-input">Type <strong>DELETE</strong> to confirm</label>
                <input class="delete-dialog-input" id="delete-dialog-input" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false">
                <p class="delete-dialog-error" role="status" aria-live="polite"></p>
                <div class="delete-dialog-actions">
                    <button class="delete-dialog-cancel" type="button">Cancel</button>
                    <button class="delete-dialog-confirm" type="button" disabled>Delete permanently</button>
                </div>
            </div>`;
        document.body.append(deleteDialog);

        const input = deleteDialog.querySelector('.delete-dialog-input');
        const confirmButton = deleteDialog.querySelector('.delete-dialog-confirm');
        const error = deleteDialog.querySelector('.delete-dialog-error');
        input.addEventListener('input', () => {
            confirmButton.disabled = input.value !== 'DELETE';
            error.textContent = '';
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !confirmButton.disabled) {
                event.preventDefault();
                confirmButton.click();
            }
        });
        deleteDialog.querySelector('.delete-dialog-cancel').addEventListener('click', () => deleteDialog.close());
        confirmButton.addEventListener('click', () => {
            if (!activeDeleteForm || input.value !== 'DELETE') return;
            const confirmation = activeDeleteForm.querySelector('[name="delete_confirmation"]');
            if (!confirmation) {
                error.textContent = 'Confirmation could not be saved. Close this dialog and reload the page.';
                return;
            }
            const form = activeDeleteForm;
            confirmation.value = input.value;
            form.dataset.deleteConfirmed = 'true';
            deleteDialog.close();
            form.requestSubmit();
        });
        deleteDialog.addEventListener('close', () => {
            activeDeleteForm = null;
            input.value = '';
            confirmButton.disabled = true;
            error.textContent = '';
        });
        return deleteDialog;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('.delete-form')) return;
        if (form.dataset.deleteConfirmed === 'true') {
            delete form.dataset.deleteConfirmed;
            return;
        }
        if (form.dataset.deleteConfirm) {
            event.preventDefault();
            const dialog = getDeleteDialog();
            activeDeleteForm = form;
            dialog.querySelector('#delete-dialog-title').textContent = form.dataset.deleteTitle || 'Delete this item?';
            dialog.querySelector('#delete-dialog-description').textContent =
                `Permanently delete ${form.dataset.deleteDescription || 'this item'}? This action cannot be undone.`;
            dialog.querySelector('#delete-dialog-input').value = '';
            dialog.querySelector('.delete-dialog-confirm').disabled = true;
            dialog.showModal();
            dialog.querySelector('#delete-dialog-input').focus();
            return;
        }
        if (!window.confirm('Delete this item? This cannot be undone.')) {
            event.preventDefault();
        }
    });

    const description = document.querySelector('[name="description"]');
    const counter = document.querySelector('[data-count-for="description"]');
    if (description && counter) {
        const updateCount = () => { counter.textContent = String(description.value.length); };
        description.addEventListener('input', updateCount);
        updateCount();
    }

    const liveConfig = document.querySelector('#live-update-config');
    const interval = Number(liveConfig?.dataset.refreshInterval) || 5000;

    const requestJson = async (url, options = {}) => {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            signal: options.signal,
        });
        if (!response.ok) {
            throw new Error(`The server returned ${response.status}.`);
        }
        return response.json();
    };

    const galleryForm = document.querySelector('#gallery-filter');
    const galleryResults = document.querySelector('#gallery-results');
    const galleryStatus = document.querySelector('#gallery-status');
    const galleryCount = document.querySelector('#gallery-count');

    if (liveConfig?.dataset.galleryEndpoint && galleryForm && galleryResults && galleryStatus && galleryCount) {
        const paramsFromForm = () => {
            const params = new URLSearchParams(new FormData(galleryForm));
            for (const [key, value] of params) {
                if (!value) params.delete(key);
            }
            return params;
        };
        let requestSequence = 0;
        let galleryController = null;

        const refreshGallery = async (updateAddress = false) => {
            galleryController?.abort();
            galleryController = new AbortController();
            const sequence = ++requestSequence;
            const params = paramsFromForm();
            try {
                const data = await requestJson(`${liveConfig.dataset.galleryEndpoint}?${params}`, { signal: galleryController.signal });
                if (sequence !== requestSequence) return;
                const changed = galleryResults.innerHTML !== data.html;
                if (changed) galleryResults.innerHTML = data.html;
                const count = Number(data.count) || 0;
                const countChanged = galleryCount.textContent !== `${count} ${count === 1 ? 'project' : 'projects'} to explore`;
                galleryCount.textContent = `${count} ${count === 1 ? 'project' : 'projects'} to explore`;
                if (changed || countChanged) galleryStatus.textContent = 'Gallery updated with the latest projects.';
                if (updateAddress) {
                    const query = params.toString();
                    history.replaceState(null, '', `/${query ? `?${query}` : ''}#projects`);
                }
            } catch (error) {
                if (error.name !== 'AbortError') galleryStatus.textContent = `Gallery update failed: ${error.message}`;
            } finally {
                if (sequence === requestSequence) galleryController = null;
            }
        };

        galleryForm.addEventListener('submit', (event) => {
            event.preventDefault();
            refreshGallery(true);
        });
        galleryResults.addEventListener('click', (event) => {
            const link = event.target.closest('a.tag, .active-filter a');
            if (!link) return;
            event.preventDefault();
            if (link.matches('.active-filter a')) {
                galleryForm.querySelector('[name="tag"]')?.remove();
            } else {
                let tagInput = galleryForm.querySelector('[name="tag"]');
                if (!tagInput) {
                    tagInput = document.createElement('input');
                    tagInput.type = 'hidden';
                    tagInput.name = 'tag';
                    galleryForm.append(tagInput);
                }
                tagInput.value = new URL(link.href).searchParams.get('tag') || '';
            }
            refreshGallery(true);
        });
        const pollGallery = () => {
            if (document.visibilityState === 'visible') refreshGallery();
            window.setTimeout(pollGallery, interval);
        };
        window.setTimeout(pollGallery, interval);
    }

    const adminEndpoint = liveConfig?.dataset.adminEndpoint;
    const adminStatus = document.querySelector('#admin-live-status');
    if (adminEndpoint && adminStatus) {
        const adminAccounts = document.querySelector('#admin-accounts');
        let adminRefreshController = null;
        let adminRefreshSequence = 0;

        const refreshAdminDashboard = async (updateAddress = false) => {
            adminRefreshController?.abort();
            adminRefreshController = new AbortController();
            const sequence = ++adminRefreshSequence;
            const params = new URLSearchParams({
                page: liveConfig.dataset.userPage || '1',
            });
            if (liveConfig.dataset.selectedUserId) {
                params.set('user_id', liveConfig.dataset.selectedUserId);
            }
            try {
                const data = await requestJson(`${adminEndpoint}?${params}`, { signal: adminRefreshController.signal });
                if (sequence !== adminRefreshSequence) return;
                const accounts = document.querySelector('#admin-accounts');
                const projects = document.querySelector('#admin-projects');
                const accountCount = document.querySelector('#admin-account-count');
                const projectCount = document.querySelector('#admin-project-count');
                const creatorTotal = document.querySelector('#admin-creator-total');
                const adminTotal = document.querySelector('#admin-role-total');
                const totalProjects = document.querySelector('#admin-project-total');
                const sidebarUsers = document.querySelector('#admin-sidebar-user-count');
                const sidebarProjects = document.querySelector('#admin-sidebar-project-count');
                const projectHeading = document.querySelector('#admin-project-heading');
                const accountsChanged = accounts && accounts.innerHTML !== data.accountsHtml;
                const projectsChanged = projects && projects.innerHTML !== data.projectsHtml;
                if (accountsChanged) accounts.innerHTML = data.accountsHtml;
                if (projectsChanged) projects.innerHTML = data.projectsHtml;
                if (accountCount) accountCount.textContent = `${data.accountCount} accounts`;
                if (projectCount) {
                    projectCount.textContent = data.selectedUsername
                        ? `${data.selectedProjectCount} ${data.selectedProjectCount === 1 ? 'project' : 'projects'}`
                        : 'Choose a creator above';
                }
                if (projectHeading) projectHeading.textContent = data.selectedUsername
                    ? `Projects by ${data.selectedUsername}.`
                    : 'Select a user.';
                if (creatorTotal) creatorTotal.textContent = String(data.creatorCount);
                if (adminTotal) adminTotal.textContent = String(data.adminCount);
                if (totalProjects) totalProjects.textContent = String(data.projectCount);
                if (sidebarUsers) sidebarUsers.textContent = String(data.accountCount);
                if (sidebarProjects) sidebarProjects.textContent = String(data.projectCount);
                liveConfig.dataset.selectedUserId = data.selectedUserId || '';
                liveConfig.dataset.userPage = String(data.userPage);
                if (updateAddress) {
                    const address = new URL(window.location.href);
                    address.searchParams.set('page', String(data.userPage));
                    if (data.selectedUserId) address.searchParams.set('user_id', String(data.selectedUserId));
                    else address.searchParams.delete('user_id');
                    address.hash = data.selectedUserId ? 'projects' : 'users';
                    history.pushState(null, '', address);
                }
                if (accountsChanged || projectsChanged) adminStatus.textContent = 'Dashboard updated with the latest selected user data.';
            } catch (error) {
                if (error.name !== 'AbortError') adminStatus.textContent = `Dashboard update failed: ${error.message}`;
            } finally {
                if (sequence === adminRefreshSequence) adminRefreshController = null;
            }
        };

        adminAccounts?.addEventListener('click', (event) => {
            const userLink = event.target.closest('[data-admin-user-id]');
            const pageLink = event.target.closest('[data-admin-page]');
            if (!userLink && !pageLink) return;
            event.preventDefault();
            if (userLink) liveConfig.dataset.selectedUserId = userLink.dataset.adminUserId;
            if (pageLink) liveConfig.dataset.userPage = pageLink.dataset.adminPage;
            refreshAdminDashboard(true);
            if (userLink) document.querySelector('#projects')?.scrollIntoView({ behavior: 'smooth' });
        });

        window.addEventListener('popstate', () => {
            const address = new URL(window.location.href);
            liveConfig.dataset.selectedUserId = address.searchParams.get('user_id') || '';
            liveConfig.dataset.userPage = address.searchParams.get('page') || '1';
            refreshAdminDashboard();
        });

        const adminNavLinks = Array.from(document.querySelectorAll('.admin-nav-link[href^="#"]'));
        adminNavLinks.forEach((link) => {
            link.addEventListener('click', () => {
                adminNavLinks.forEach((item) => {
                    item.classList.remove('active');
                    item.removeAttribute('aria-current');
                });
                link.classList.add('active');
                link.setAttribute('aria-current', 'location');
            });
        });

        if ('IntersectionObserver' in window) {
            const sectionObserver = new IntersectionObserver((entries) => {
                const visible = entries.filter((entry) => entry.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
                if (!visible) return;
                adminNavLinks.forEach((link) => {
                    const active = link.hash === `#${visible.target.id}`;
                    link.classList.toggle('active', active);
                    if (active) link.setAttribute('aria-current', 'location');
                    else link.removeAttribute('aria-current');
                });
            }, { rootMargin: '-15% 0px -70% 0px', threshold: [0, 0.1, 0.5] });
            adminNavLinks.forEach((link) => {
                const section = document.querySelector(link.hash);
                if (section) sectionObserver.observe(section);
            });
        }

        const pollAdminDashboard = async () => {
            if (document.visibilityState === 'visible') {
                refreshAdminDashboard();
            }
            window.setTimeout(pollAdminDashboard, interval);
        };
        window.setTimeout(pollAdminDashboard, interval);
    }
})();
