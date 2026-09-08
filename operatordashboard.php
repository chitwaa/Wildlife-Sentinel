<?php
session_start();

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] ?? '') !== 'OPERATOR') {
    header('Location: login.html?error=invalid');
    exit;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Wildlife Sentinel Tourism and Lodge Operator Dashboard">
    <title>Operator Dashboard | Wildlife Sentinel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="navbar-inner">
            <a href="index.html" class="brand">
                <span class="brand-icon">🛡️</span>
                <span>Wildlife Sentinel</span>
            </a>

            <nav class="nav-links">
                <a href="operatordashboard.php" class="nav-link active">Dashboard</a>
                <a href="#safety-overview" class="nav-link">Safety Overview</a>
                <a href="#recent-activity" class="nav-link">Recent Activity</a>
                <a href="#guest-safety" class="nav-link">Guest Safety</a>
            </nav>

            <div class="nav-actions">
                <div class="profile-mini">
                    <div class="avatar" id="profileAvatar">O</div>
                    <span class="profile-mini-name" id="profileName">Loading…</span>
                </div>

                <button class="menu-button" aria-label="Open navigation menu">☰</button>
            </div>
        </div>
    </header>

    <main class="page">
        <div class="container">
            <div class="dashboard-header operator-header">
                <div>
                    <span class="badge badge-info" id="monitoringBadge">● MONITORING</span>
                    <h1>Lodge Dashboard</h1>
                    <p class="text-muted" id="dashboardIntro">Loading live safety data from the database…</p>
                </div>

                <div class="operator-location">
                    <span class="text-small text-muted">Monitoring Area</span>
                    <strong id="assignedZoneName">Loading…</strong>
                    <span class="text-small text-success" id="monitoringStatus">● Loading…</span>
                </div>
            </div>

            <section class="operator-safety-banner" id="safety-overview">
                <div class="operator-safety-icon" id="summaryIcon">…</div>
                <div class="operator-safety-content">
                    <span class="text-small">CURRENT SAFETY STATUS</span>
                    <h2 id="summaryHeadline">Loading…</h2>
                    <p id="summaryMessage">Loading live safety conditions from the database…</p>
                </div>
                <span class="badge badge-info" id="summaryBadge">LOADING</span>
            </section>

            <section class="stats-grid operator-stats">
                <div class="stat-card">
                    <div class="stat-icon">🛡️</div>
                    <div>
                        <div class="stat-value" id="statCurrentRisk">—</div>
                        <div class="stat-label">Current Risk</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📍</div>
                    <div>
                        <div class="stat-value" id="statRecentActivity">—</div>
                        <div class="stat-label">Recent Activity</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🔔</div>
                    <div>
                        <div class="stat-value" id="statActiveAlerts">—</div>
                        <div class="stat-label">Active Alerts</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <div>
                        <div class="stat-value" id="statOpenIncidents">—</div>
                        <div class="stat-label">Open Incidents</div>
                    </div>
                </div>
            </section>

            <div class="dashboard operator-dashboard">
                <div class="dashboard-main">
                    <section class="card" id="safety-overview-card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Area Safety Overview</h2>
                                <p class="card-subtitle">Live zone information from the database</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="operator-risk">
                                <div class="risk-circle low" id="zoneRiskCircle">LOADING</div>
                                <h3 id="zoneStatusTitle">Loading…</h3>
                                <p class="text-muted text-small" id="zoneStatusDescription">Loading live zone information from the database…</p>
                            </div>

                            <div class="guest-safety-grid" style="margin-top: 1.5rem;">
                                <div class="guest-safety-item">
                                    <div class="guest-safety-icon">📍</div>
                                    <div>
                                        <strong>Assigned Zone</strong>
                                        <p class="text-small text-muted" id="zoneMeta">Loading…</p>
                                    </div>
                                    <span class="badge badge-info" id="zoneActiveBadge">LOADING</span>
                                </div>

                                <div class="guest-safety-item">
                                    <div class="guest-safety-icon">🗺️</div>
                                    <div>
                                        <strong>Zone Coordinates</strong>
                                        <p class="text-small text-muted" id="zoneCoordinates">Loading…</p>
                                    </div>
                                    <span class="badge badge-info" id="zoneRiskBadge">LOADING</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card" id="recent-activity">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Recent Activity</h2>
                                <p class="card-subtitle">Latest incidents from your assigned area</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="operator-activity-list" id="recentActivityList">
                                <div class="text-small text-muted">Loading recent activity…</div>
                            </div>
                        </div>
                    </section>

                    <section class="card" id="guest-safety">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Guest Safety</h2>
                                <p class="card-subtitle">Route guidance derived from the latest database activity</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="guest-safety-grid" id="guestSafetyList">
                                <div class="text-small text-muted">Loading guest safety guidance…</div>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="dashboard-sidebar">
                    <section class="card">
                        <div class="card-header">
                            <h2 class="card-title">Area Risk</h2>
                        </div>

                        <div class="card-body">
                            <div class="operator-risk">
                                <div class="risk-circle low" id="sidebarRiskCircle">LOADING</div>
                                <h3 id="sidebarRiskTitle">Loading…</h3>
                                <p class="text-muted text-small" id="sidebarRiskText">Loading live risk information from the database…</p>
                            </div>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h2 class="card-title">Safety Notice</h2>
                        </div>

                        <div class="card-body">
                            <div class="operator-notice">
                                <div class="stat-icon">ℹ️</div>
                                <h3>Stay informed</h3>
                                <p class="text-muted text-small" id="noticeText">Loading live guidance from the database…</p>
                                <a href="#safety-overview" class="btn btn-primary btn-block">Review Safety Overview</a>
                            </div>
                        </div>
                    </section>

                    <section class="card operator-privacy-card">
                        <div class="card-body">
                            <div class="stat-icon">🛡️</div>
                            <h3>Safety Information</h3>
                            <p class="text-muted text-small">Wildlife Sentinel shows only the live zone data stored in the database for your assigned lodge area.</p>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </main>

    <footer class="dashboard-footer">
        <div class="container">
            <div class="flex justify-between flex-wrap gap-md">
                <div>
                    <div class="brand" style="color:white;">
                        <span class="brand-icon">🛡️</span>
                        Wildlife Sentinel
                    </div>
                    <p class="footer-text">Intelligent wildlife protection.</p>
                </div>

                <div class="footer-text">Tourism Safety</div>
            </div>
        </div>
    </footer>

    <div class="mobile-menu hidden" id="mobileMenu">
        <a href="operatordashboard.php" class="active">Dashboard</a>
        <a href="#safety-overview">Safety Overview</a>
        <a href="#recent-activity">Recent Activity</a>
        <a href="#guest-safety">Guest Safety</a>
        <a href="login.html">Sign Out</a>
    </div>

    <script>
        const profileAvatar = document.getElementById('profileAvatar');
        const profileName = document.getElementById('profileName');
        const monitoringBadge = document.getElementById('monitoringBadge');
        const dashboardIntro = document.getElementById('dashboardIntro');
        const assignedZoneName = document.getElementById('assignedZoneName');
        const monitoringStatus = document.getElementById('monitoringStatus');
        const summaryIcon = document.getElementById('summaryIcon');
        const summaryHeadline = document.getElementById('summaryHeadline');
        const summaryMessage = document.getElementById('summaryMessage');
        const summaryBadge = document.getElementById('summaryBadge');
        const statCurrentRisk = document.getElementById('statCurrentRisk');
        const statRecentActivity = document.getElementById('statRecentActivity');
        const statActiveAlerts = document.getElementById('statActiveAlerts');
        const statOpenIncidents = document.getElementById('statOpenIncidents');
        const zoneRiskCircle = document.getElementById('zoneRiskCircle');
        const zoneStatusTitle = document.getElementById('zoneStatusTitle');
        const zoneStatusDescription = document.getElementById('zoneStatusDescription');
        const zoneMeta = document.getElementById('zoneMeta');
        const zoneActiveBadge = document.getElementById('zoneActiveBadge');
        const zoneCoordinates = document.getElementById('zoneCoordinates');
        const zoneRiskBadge = document.getElementById('zoneRiskBadge');
        const recentActivityList = document.getElementById('recentActivityList');
        const guestSafetyList = document.getElementById('guestSafetyList');
        const sidebarRiskCircle = document.getElementById('sidebarRiskCircle');
        const sidebarRiskTitle = document.getElementById('sidebarRiskTitle');
        const sidebarRiskText = document.getElementById('sidebarRiskText');
        const noticeText = document.getElementById('noticeText');
        const mobileMenu = document.getElementById('mobileMenu');
        const menuButton = document.querySelector('.menu-button');

        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function formatDateTime(value) {
            if (!value) {
                return 'Unknown time';
            }

            const date = new Date(value.replace(' ', 'T'));
            if (Number.isNaN(date.getTime())) {
                return String(value);
            }

            return date.toLocaleString([], {
                dateStyle: 'medium',
                timeStyle: 'short',
            });
        }

        function formatShortCoordinates(latitude, longitude) {
            if (latitude === null || latitude === undefined || longitude === null || longitude === undefined) {
                return 'Not stored in the database';
            }

            const lat = Number(latitude).toFixed(5);
            const lng = Number(longitude).toFixed(5);
            return `${lat}, ${lng}`;
        }

        function badgeClassForRisk(risk) {
            switch (String(risk || '').toUpperCase()) {
                case 'LOW':
                    return 'badge-success';
                case 'MEDIUM':
                    return 'badge-medium';
                case 'HIGH':
                    return 'badge-warning';
                case 'CRITICAL':
                    return 'badge-danger';
                default:
                    return 'badge-info';
            }
        }

        function circleClassForRisk(risk) {
            switch (String(risk || '').toUpperCase()) {
                case 'LOW':
                    return 'risk-circle low';
                case 'MEDIUM':
                    return 'risk-circle medium';
                case 'HIGH':
                    return 'risk-circle high';
                case 'CRITICAL':
                    return 'risk-circle critical';
                default:
                    return 'risk-circle low';
            }
        }

        function summaryIconForRisk(risk) {
            switch (String(risk || '').toUpperCase()) {
                case 'LOW':
                    return '✓';
                case 'MEDIUM':
                    return '⚠';
                case 'HIGH':
                    return '▲';
                case 'CRITICAL':
                    return '!';
                default:
                    return '…';
            }
        }

        function activityBadgeClass(severity) {
            switch (String(severity || '').toUpperCase()) {
                case 'LOW':
                    return 'badge-success';
                case 'MEDIUM':
                    return 'badge-medium';
                case 'HIGH':
                    return 'badge-warning';
                case 'CRITICAL':
                    return 'badge-danger';
                default:
                    return 'badge-info';
            }
        }

        function activityTitle(category, source) {
            const categoryLabel = String(category || '').replaceAll('_', ' ').toLowerCase();
            const sourceLabel = String(source || '').toLowerCase();
            return categoryLabel ? categoryLabel.replace(/\b\w/g, (letter) => letter.toUpperCase()) : sourceLabel.toUpperCase();
        }

        function renderRecentActivity(items) {
            if (!items.length) {
                recentActivityList.innerHTML = '<div class="text-small text-muted">No recent activity stored for this zone.</div>';
                return;
            }

            recentActivityList.innerHTML = items.map((item) => `
                <article class="operator-activity">
                    <div class="operator-activity-icon">${escapeHtml(item.icon || '📍')}</div>
                    <div>
                        <h3>${escapeHtml(activityTitle(item.category, item.source))}</h3>
                        <p class="text-muted text-small">${escapeHtml(item.description || 'No description available from the database.')}</p>
                        <span class="text-small text-muted">${escapeHtml(formatDateTime(item.created_at))}</span>
                    </div>
                    <span class="badge ${activityBadgeClass(item.severity)}">${escapeHtml(String(item.severity || 'UNKNOWN').toUpperCase())}</span>
                </article>
            `).join('');
        }

        function renderGuestSafety(items) {
            if (!items.length) {
                guestSafetyList.innerHTML = '<div class="text-small text-muted">No route guidance available yet.</div>';
                return;
            }

            guestSafetyList.innerHTML = items.map((item) => `
                <div class="guest-safety-item">
                    <div class="guest-safety-icon">🚶</div>
                    <div>
                        <strong>${escapeHtml(item.label)}</strong>
                        <p class="text-small text-muted">${escapeHtml(item.description)}</p>
                    </div>
                    <span class="badge ${escapeHtml(item.badge_class)}">${escapeHtml(item.badge)}</span>
                </div>
            `).join('');
        }

        function renderProfile(profile) {
            profileAvatar.textContent = profile?.initials || 'O';
            profileName.textContent = profile?.full_name || 'Operator';
        }

        function renderDashboard(payload) {
            const zone = payload.zone || {};
            const stats = payload.stats || {};
            const summary = payload.summary || {};

            renderProfile(payload.profile || {});

            monitoringBadge.textContent = `● ${String(summary.badge_label || stats.current_risk || 'MONITORING').toUpperCase()}`;
            dashboardIntro.textContent = summary.message || 'Live zone data is loaded from the database.';
            assignedZoneName.textContent = zone.zone_name || 'Unassigned';
            monitoringStatus.textContent = zone.is_active ? '● Monitoring Active' : '● Monitoring Paused';

            summaryIcon.textContent = summaryIconForRisk(stats.current_risk || zone.risk_level);
            summaryHeadline.textContent = summary.headline || 'Live safety data loaded';
            summaryMessage.textContent = summary.message || 'Live safety data loaded from the database.';
            summaryBadge.textContent = String(summary.badge_label || 'UNKNOWN').toUpperCase();
            summaryBadge.className = `badge ${summary.badge_class || 'badge-info'}`;

            statCurrentRisk.textContent = String(stats.current_risk || 'UNKNOWN').toUpperCase();
            statRecentActivity.textContent = String(stats.recent_activity ?? 0).padStart(2, '0');
            statActiveAlerts.textContent = String(stats.active_alerts ?? 0).padStart(2, '0');
            statOpenIncidents.textContent = String(stats.open_incidents ?? 0).padStart(2, '0');

            zoneRiskCircle.textContent = String(stats.current_risk || 'LOW').toUpperCase();
            zoneRiskCircle.className = circleClassForRisk(stats.current_risk || zone.risk_level);
            zoneStatusTitle.textContent = summary.headline || 'Live safety data loaded';
            zoneStatusDescription.textContent = summary.message || 'Live safety data loaded from the database.';
            zoneMeta.textContent = `Zone ID ${zone.zone_id ?? '—'} · ${zone.zone_name || 'Unassigned'}`;
            zoneActiveBadge.textContent = zone.is_active ? 'ACTIVE' : 'INACTIVE';
            zoneActiveBadge.className = zone.is_active ? 'badge badge-success' : 'badge badge-danger';
            zoneCoordinates.textContent = formatShortCoordinates(zone.latitude, zone.longitude);
            zoneRiskBadge.textContent = String(stats.current_risk || 'UNKNOWN').toUpperCase();
            zoneRiskBadge.className = `badge ${badgeClassForRisk(stats.current_risk || zone.risk_level)}`;

            sidebarRiskCircle.textContent = String(stats.current_risk || 'LOW').toUpperCase();
            sidebarRiskCircle.className = circleClassForRisk(stats.current_risk || zone.risk_level);
            sidebarRiskTitle.textContent = summary.headline || 'Live safety data loaded';
            sidebarRiskText.textContent = summary.message || 'Live safety data loaded from the database.';
            noticeText.textContent = summary.message || 'Continue reviewing live incident records before sending guests on outdoor activities.';

            renderRecentActivity(payload.recent_activity || []);
            renderGuestSafety(payload.safety_items || []);
        }

        async function loadOperatorDashboard() {
            try {
                const response = await fetch('backend/operatordashboarddata.php', {
                    credentials: 'same-origin',
                });

                if (response.status === 401) {
                    window.location.href = 'login.html?error=invalid';
                    return;
                }

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const payload = await response.json();

                if (!payload.success) {
                    throw new Error(payload.message || payload.error || 'Unable to load operator dashboard data.');
                }

                renderDashboard(payload);
            } catch (error) {
                console.error('Failed to load operator dashboard:', error);
                recentActivityList.innerHTML = '<div class="text-small text-muted">Dashboard unavailable — unable to load live data from the database.</div>';
                guestSafetyList.innerHTML = '<div class="text-small text-muted">Dashboard unavailable — unable to load live data from the database.</div>';
                dashboardIntro.textContent = 'Unable to load live data from the database.';
                summaryHeadline.textContent = 'Dashboard unavailable';
                summaryMessage.textContent = 'Unable to load live data from the database.';
                noticeText.textContent = 'Unable to load live data from the database.';
            }
        }

        menuButton.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });

        document.querySelectorAll('.mobile-menu a').forEach((link) => {
            link.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
            });
        });

        loadOperatorDashboard();
    </script>
</body>
</html>
