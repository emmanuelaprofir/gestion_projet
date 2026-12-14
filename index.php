<?php
session_start();
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ProjetController.php';
require_once __DIR__ . '/controllers/TacheController.php';
$id_utilisateur = (int) ($_SESSION['id_utilisateur'] ?? 0);
$utilisateurConnecte = afficherUtilisateurByIdController($db, $id_utilisateur);
$nomUtilisateurConnecte = isset($utilisateurConnecte['prenom'], $utilisateurConnecte['nom'])
    ? $utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']
    : 'Mon espace';
$projets = [];
$taches = [];
$evenements = [];
$nombreProjetsEnCours = 0;
$nombreProjetsTermines = 0;
if ($id_utilisateur > 0) {
    $projets = afficherProjetParIdUtilisateurController($db, $id_utilisateur);
    $taches = afficherTacheParIdUtilisateurController($db, $id_utilisateur);
    $aujourdHui = date('Y-m-d');
    foreach ($projets as $projet) {
        $dateDebutProjet = !empty($projet['date_debut']) ? substr($projet['date_debut'], 0, 10) : null;
        $dateFinProjet = !empty($projet['date_fin']) ? substr($projet['date_fin'], 0, 10) : null;
        if ($dateFinProjet !== null && $dateFinProjet < $aujourdHui) {
            $nombreProjetsTermines++;
        } elseif ($dateDebutProjet !== null && $dateFinProjet !== null && $dateDebutProjet <= $aujourdHui && $dateFinProjet >= $aujourdHui) {
            $nombreProjetsEnCours++;
        }
    }
    // Ajout des projets au calendrier
    foreach ($projets as $projet) {
        if (empty($projet['date_debut']) || empty($projet['date_fin'])) {
            continue;
        }
        try {
            $debut = new DateTimeImmutable(substr($projet['date_debut'], 0, 10));
            $fin = new DateTimeImmutable(substr($projet['date_fin'], 0, 10));
            if ($debut > $fin) {
                continue;
            }
            for ($date = $debut; $date <= $fin; $date = $date->modify('+1 day')) {
                $evenements[] = [
                    'name' => $projet['nom'],
                    'date' => $date->format('Y-m-d'),
                    'color' => 'project',
                    'hue' => (((int) $projet['id'] * 137) % 360),
                    'status' => 'Projet',
                    'type' => 'projet'
                ];
            }
        } catch (Exception $e) {
            continue;
        }
    }
    // Ajout des échéances des tâches au calendrier
    foreach ($taches as $tache) {
        if (empty($tache['date_limite'])) {
            continue;
        }
        $status = $tache['status'] ?? 'a_faire';
        $couleurs = [
            'a_faire' => 'purple',
            'en_cours' => 'blue',
            'terminee' => 'green'
        ];
        $evenements[] = [
            'name' => $tache['nom'],
            'date' => substr($tache['date_limite'], 0, 10),
            'color' => $couleurs[$status] ?? 'orange',
            'status' => $status,
            'type' => 'tache'
        ];
    }
}
$evenementsJson = json_encode(
    $evenements,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion de projets</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/app-pages.css">
<style>
.event.project {
    color: #fff;
}
.dashboard-lists { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin: 20px 0; }
.list-card { padding: 20px; border-radius: 16px; background: #fff; box-shadow: 0 8px 24px rgba(32, 35, 54, .06); }
.list-card h2 { margin: 0 0 14px; font-size: 17px; }
.list-card ul { list-style: none; padding: 0; margin: 0; }
.list-card li { padding: 12px 0; border-top: 1px solid #ececf2; }
.list-card li:first-child { border-top: 0; }
.list-card li strong, .list-card li span { display: block; }
.list-card li span, .list-card li p, .empty-state { color: #777b8b; font-size: 13px; }
.list-card li p { margin: 7px 0 0; }
</style>
</head>
<body>
<div class="app">
    <?php $pageActive = ''; require __DIR__ . '/views/layouts/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div>
                <div class="eyebrow">Votre espace de travail</div>
                <h1>Vue d'ensemble</h1>
            </div>
            <div class="top-actions">
                <input class="search" id="search" type="search" placeholder="Rechercher un projet ou une tâche..." aria-label="Rechercher un projet ou une tâche">
                <button class="primary-button" id="addProject" type="button">
                    ＋ Nouveau projet
                </button>
            </div>
        </header>
        <section class="overview">
            <div class="stat-card">
                <div class="stat-label">Projets en cours</div>
                <div class="stat-value" id="activeCount"><?= $nombreProjetsEnCours ?></div>
                <div class="stat-detail">Projets avec une période en cours</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Projets terminés</div>
                <div class="stat-value"><?= $nombreProjetsTermines ?></div>
                <div class="stat-detail">Projets dont la date de fin est passée</div>
            </div>
        </section>
        <section class="dashboard-lists">
            <div class="list-card">
                <h2>Projets</h2>
                <?php if (!$projets): ?>
                    <p class="empty-state">Aucun projet pour le moment.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($projets as $projet): ?>
                            <li>
                                <strong style="color:hsl(<?= (int) (((int) $projet['id'] * 137) % 360) ?> 62% 42%)"><?= htmlspecialchars($projet['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($projet['date_debut'] ? date('d/m/Y', strtotime($projet['date_debut'])) : 'Date non définie', ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($projet['date_fin'] ? date('d/m/Y', strtotime($projet['date_fin'])) : 'Date non définie', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($projet['description'])): ?><p><?= htmlspecialchars($projet['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="list-card">
                <h2>Tâches</h2>
                <?php if (!$taches): ?>
                    <p class="empty-state">Aucune tâche pour le moment.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($taches as $tache): ?>
                            <li>
                                <strong><?= htmlspecialchars($tache['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($tache['status'] ?? '', ENT_QUOTES, 'UTF-8') ?><?= !empty($tache['date_limite']) ? ' · ' . htmlspecialchars(date('d/m/Y', strtotime($tache['date_limite'])), ENT_QUOTES, 'UTF-8') : '' ?></span>
                                <?php if (!empty($tache['description'])): ?><p><?= htmlspecialchars($tache['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
        <section class="calendar-card">
            <div class="calendar-header">
                <div class="calendar-title" id="monthTitle"></div>
                <div class="calendar-controls">
                    <button id="todayButton" type="button">Aujourd'hui</button>
                    <button id="previousMonth" type="button" aria-label="Mois précédent">‹</button>
                    <button id="nextMonth" type="button" aria-label="Mois suivant">›</button>
                </div>
            </div>
            <div class="calendar-grid" id="calendar">
                <div class="weekday">Lun.</div>
                <div class="weekday">Mar.</div>
                <div class="weekday">Mer.</div>
                <div class="weekday">Jeu.</div>
                <div class="weekday">Ven.</div>
                <div class="weekday">Sam.</div>
                <div class="weekday">Dim.</div>
            </div>
            <div class="legend">
                <div class="legend-item">
                    <span class="legend-dot" style="background:#e0a96d"></span>
                    Projets
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background:#8178ed"></span>
                    À faire
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background:#6ca4e8"></span>
                    En cours
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background:#62bd8b"></span>
                    Terminée
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background:#e8a34f"></span>
                    Autre
                </div>
            </div>
        </section>
    </main>
</div>
<script>
const events = <?= $evenementsJson ?: '[]' ?>;
const calendar = document.getElementById("calendar");
const monthTitle = document.getElementById("monthTitle");
const search = document.getElementById("search");
let displayedDate = new Date();
// Si aucun projet n'est en cours ce mois-ci, ouvrir le calendrier sur le
// prochain projet pour que son planning soit visible dès l'arrivée.
const todayKey = [displayedDate.getFullYear(), String(displayedDate.getMonth() + 1).padStart(2, "0"), String(displayedDate.getDate()).padStart(2, "0")].join("-");
const projectEvents = events.filter(item => item.type === "projet").sort((a, b) => a.date.localeCompare(b.date));
const projectThisMonth = projectEvents.some(item => item.date.slice(0, 7) === todayKey.slice(0, 7));
const nextProject = projectEvents.find(item => item.date >= todayKey);
if (!projectThisMonth && nextProject) {
    const [year, month] = nextProject.date.split("-").map(Number);
    displayedDate = new Date(year, month - 1, 1);
}
let searchText = "";
function renderCalendar() {
    calendar.querySelectorAll(".day").forEach(day => day.remove());
    const year = displayedDate.getFullYear();
    const month = displayedDate.getMonth();
    monthTitle.textContent = new Intl.DateTimeFormat("fr-FR", {
        month: "long",
        year: "numeric"
    }).format(displayedDate);
    const firstDay = new Date(year, month, 1);
    const startOffset = (firstDay.getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPreviousMonth = new Date(year, month, 0).getDate();
    const today = new Date();
    const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;
    for (let index = 0; index < totalCells; index++) {
        let dayNumber;
        let cellDate;
        let otherMonth = false;
        if (index < startOffset) {
            dayNumber = daysInPreviousMonth - startOffset + index + 1;
            cellDate = new Date(year, month - 1, dayNumber);
            otherMonth = true;
        } else if (index >= startOffset + daysInMonth) {
            dayNumber = index - startOffset - daysInMonth + 1;
            cellDate = new Date(year, month + 1, dayNumber);
            otherMonth = true;
        } else {
            dayNumber = index - startOffset + 1;
            cellDate = new Date(year, month, dayNumber);
        }
        const dateKey = [
            cellDate.getFullYear(),
            String(cellDate.getMonth() + 1).padStart(2, "0"),
            String(cellDate.getDate()).padStart(2, "0")
        ].join("-");
        const cell = document.createElement("div");
        cell.className = "day";
        if (otherMonth) cell.classList.add("other-month");
        if (cellDate.toDateString() === today.toDateString()) {
            cell.classList.add("today");
        }
        const number = document.createElement("div");
        number.className = "day-number";
        number.textContent = dayNumber;
        cell.appendChild(number);
        events
            .filter(eventItem =>
                eventItem.date === dateKey &&
                eventItem.name.toLowerCase().includes(searchText)
            )
            .forEach(eventItem => {
                const event = document.createElement("button");
                event.type = "button";
                event.className = `event ${eventItem.color}`;
                event.textContent = eventItem.name;
                if (eventItem.type === "projet") {
                    event.style.backgroundColor = `hsl(${eventItem.hue} 62% 44%)`;
                    event.style.color = "#fff";
                }
                event.title = `${eventItem.name} - ${eventItem.status}`;
                event.addEventListener("click", () => {
                    alert(
                        `${eventItem.name}\n` +
                        `Date : ${new Date(eventItem.date + "T12:00:00").toLocaleDateString("fr-FR")}\n` +
                        `Type : ${eventItem.type}\n` +
                        `Statut : ${eventItem.status}`
                    );
                });
                cell.appendChild(event);
            });
        calendar.appendChild(cell);
    }
}
document.getElementById("previousMonth").addEventListener("click", () => {
    displayedDate = new Date(
        displayedDate.getFullYear(),
        displayedDate.getMonth() - 1,
        1
    );
    renderCalendar();
});
document.getElementById("nextMonth").addEventListener("click", () => {
    displayedDate = new Date(
        displayedDate.getFullYear(),
        displayedDate.getMonth() + 1,
        1
    );
    renderCalendar();
});
document.getElementById("todayButton").addEventListener("click", () => {
    displayedDate = new Date();
    renderCalendar();
});
search.addEventListener("input", () => {
    searchText = search.value.trim().toLowerCase();
    renderCalendar();
});
document.getElementById("addProject").addEventListener("click", () => {
    window.location.href = "mes_projets.php";
});
renderCalendar();
</script>
</body>
</html>
