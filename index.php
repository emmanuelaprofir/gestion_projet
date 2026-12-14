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
$projets = [];
$taches = [];
$evenements = [];
$nombreProjets = 0;
$nombreEcheances = 0;
$nombreTachesTerminees = 0;
if ($id_utilisateur > 0) {
    $projets = afficherProjetParIdUtilisateurController($db, $id_utilisateur);
    $taches = afficherTacheParIdUtilisateurController($db, $id_utilisateur);
    $nombreProjets = nombreProjetsParIdUtilisateurController($db, $id_utilisateur);
    $nombreTachesTerminees = nombreTachesTermineesParIdUtilisateurController($db, $id_utilisateur);
    $moisActuel = (int) date('m');
    $anneeActuelle = (int) date('Y');
    $nombreEcheances = nombreEcheancesParIdUtilisateurParMoisController($db, $id_utilisateur, $anneeActuelle, $moisActuel);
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
<style>
.event.project {
    background-color: #e0a96d;
    color: #fff;
}
</style>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand"><div class="brand-icon">P</div> planify</div>
        <div class="account">
            <div class="avatar">EP</div>
            <div>
                <div class="account-name">Emmanuela Profir</div>
                <div class="account-type">Espace personnel</div>
            </div>
        </div>
        <div class="nav-label">Espace de travail</div>
        <nav class="nav">
            <button class="nav-link active" type="button">
                <span>▦</span> Projets
            </button>
            <button class="nav-link" type="button">
                <span>⚙</span> Paramètres
            </button>
        </nav>
        <div class="sidebar-bottom">Planify · Gestion de projets</div>
    </aside>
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
                <div class="stat-label">Projets</div>
                <div class="stat-value" id="activeCount">
                    <?= $nombreProjets ?>
                </div>
                <div class="stat-detail">Projets enregistrés</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Échéances ce mois</div>
                <div class="stat-value" id="deadlineCount">
                    <?= $nombreEcheances ?>
                </div>
                <div class="stat-detail">Dates à surveiller</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tâches terminées</div>
                <div class="stat-value">
                    <?= $nombreTachesTerminees ?>
                </div>
                <div class="stat-detail">Depuis le début</div>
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
    window.location.href = "projets/creer.php";
});
renderCalendar();
</script>
</body>
</html>