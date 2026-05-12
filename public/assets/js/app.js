/* =====================================================================
   Fichier : public/assets/js/app.js
   Rôle    : Code JavaScript front-end de l'application
   =====================================================================
   - Affiche les graphiques du tableau de bord avec Chart.js
   - Effectue des appels AJAX (fetch) vers /api/stats_api.php
   - Gère quelques interactions UI (auto-hide des messages flash)

   Pré-requis : la balise <script src="Chart.js"></script> est déjà
   chargée dans header.php.
   ===================================================================== */

// On attend que le DOM soit complètement chargé avant de manipuler les éléments
document.addEventListener('DOMContentLoaded', () => {
    initFlashAutoHide();   // disparition auto des messages flash
    initDashboardCharts(); // graphiques sur la page tableau de bord
});

/* ---------------------------------------------------------------------
 * Auto-fermeture des messages flash au bout de 5 secondes
 * ------------------------------------------------------------------- */
function initFlashAutoHide() {
    const flashes = document.querySelectorAll('.flash');
    flashes.forEach((flash) => {
        // setTimeout : fonction exécutée après un délai en millisecondes
        setTimeout(() => {
            flash.style.transition = 'opacity 0.5s';
            flash.style.opacity = '0';
            // On retire complètement l'élément du DOM après la transition
            setTimeout(() => flash.remove(), 500);
        }, 5000); // 5 secondes
    });
}

/* ---------------------------------------------------------------------
 * Initialisation des graphiques du tableau de bord
 * On ne fait rien si les <canvas> n'existent pas (on n'est pas sur dashboard)
 * ------------------------------------------------------------------- */
async function initDashboardCharts() {
    const canvasCat = document.getElementById('chart-categories');
    const canvasEvo = document.getElementById('chart-evolution');

    // Si aucun canvas, on n'est pas sur la page dashboard -> on quitte
    if (!canvasCat && !canvasEvo) return;

    // === Camembert : dépenses par catégorie ===
    if (canvasCat) {
        try {
            // Appel AJAX : on attend (await) la réponse du serveur
            const reponse = await fetch('../api/stats_api.php?type=categories');
            const data = await reponse.json();

            // Si pas de données, on affiche un message
            if (!data.labels || data.labels.length === 0) {
                canvasCat.replaceWith(messageVide("Aucune dépense ce mois-ci."));
            } else {
                // Création du graphique Chart.js
                new Chart(canvasCat, {
                    type: 'doughnut',    // type : camembert avec trou (donut)
                    data: {
                        labels: data.labels,
                        datasets: [{
                            data: data.valeurs,
                            backgroundColor: data.couleurs,
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                // Format des info-bulles : "Catégorie : 123,45 €"
                                callbacks: {
                                    label: (ctx) => `${ctx.label}: ${ctx.parsed.toFixed(2)} €`
                                }
                            }
                        }
                    }
                });
            }
        } catch (e) {
            console.error('Erreur chargement chart catégories', e);
        }
    }

    // === Courbe : évolution des dépenses sur 6 mois ===
    if (canvasEvo) {
        try {
            const reponse = await fetch('../api/stats_api.php?type=evolution');
            const data = await reponse.json();

            if (!data.labels || data.labels.length === 0) {
                canvasEvo.replaceWith(messageVide("Pas encore d'historique."));
            } else {
                new Chart(canvasEvo, {
                    type: 'line', // courbe
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'Dépenses (€)',
                            data: data.valeurs,
                            borderColor: '#e74c3c',
                            backgroundColor: 'rgba(231, 76, 60, 0.1)',
                            fill: true,
                            tension: 0.3 // courbure de la ligne
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        } catch (e) {
            console.error('Erreur chargement chart évolution', e);
        }
    }
}

/* ---------------------------------------------------------------------
 * Helper : crée un élément "message vide" pour remplacer un canvas
 * ------------------------------------------------------------------- */
function messageVide(texte) {
    const p = document.createElement('p');
    p.className = 'vide';
    p.textContent = texte;
    return p;
}
