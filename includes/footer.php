<?php
/**
 * =====================================================================
 * Fichier : includes/footer.php
 * Rôle    : Pied de page commun à toutes les pages
 * =====================================================================
 * Ferme la balise <main> ouverte dans header.php et inclut le script JS
 * global ainsi que les balises de fin de document HTML.
 * =====================================================================
 */
?>
</main> <!-- fin de .container ouverte dans header.php -->

<!-- ====================================================== -->
<!-- PIED DE PAGE                                            -->
<!-- ====================================================== -->
<footer class="footer">
    <p>&copy; <?= date('Y') ?> Budget Collaboratif — Projet Semestriel 1 ING</p>
    <p class="footer-sub">Application web de gestion collaborative de budget personnel</p>
</footer>

<!-- Script JavaScript principal de l'application -->
<script src="assets/js/app.js"></script>
</body>
</html>
