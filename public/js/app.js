/* ==========================================================================
   Scripts communs à toutes les pages connectées
   ==========================================================================
   Chargé par resources/views/partials/scripts.blade.php (attribut defer).
   Sans bibliothèque. Chaque fonctionnalité est une fonction indépendante,
   activée seulement si les éléments concernés existent sur la page
   (repérés par des attributs data-*).

     1. initialiserMenu()             menu hamburger         [data-bouton-menu]
     2. initialiserRecherche()        recherche instantanée  [data-recherche]
     3. initialiserListesLiees()      filière / semestre ->  [data-liee]
                                      promotions, classes
     4. initialiserChampRole()        champ filière du chef  [data-role]
     5. initialiserConfirmations()    « Êtes-vous sûr ? »    [data-confirmer]
     6. initialiserEnvoiAuto()        filtres sans bouton    [data-envoi-auto]
     7. initialiserControleTaille()   PDF de plus de 20 Mo   [data-taille-max]
     8. initialiserApercuClasse()     « IG3-ARI/A » en direct [data-apercu-classe]

   Important : tout ceci améliore le confort, mais la sécurité est faite
   côté serveur (middlewares, Policies, validation). Sans JavaScript,
   l'application reste utilisable.
   ========================================================================== */
(function () {
    'use strict';

    /* 1. Menu hamburger ---------------------------------------------------
       Ouvre / ferme le panneau. Se ferme aussi avec Échap et par un clic
       en dehors. aria-expanded tient les lecteurs d'écran informés. */
    function initialiserMenu() {
        var bouton = document.querySelector('[data-bouton-menu]');
        var menu = document.querySelector('[data-menu]');
        if (!bouton || !menu) return;

        function ouvrir() {
            menu.hidden = false;
            bouton.setAttribute('aria-expanded', 'true');
            bouton.setAttribute('aria-label', 'Fermer le menu');
            var premierLien = menu.querySelector('a, button');
            if (premierLien) premierLien.focus();
        }

        function fermer(rendreFocus) {
            menu.hidden = true;
            bouton.setAttribute('aria-expanded', 'false');
            bouton.setAttribute('aria-label', 'Ouvrir le menu');
            if (rendreFocus) bouton.focus();
        }

        bouton.addEventListener('click', function () {
            menu.hidden ? ouvrir() : fermer(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !menu.hidden) fermer(true);
        });

        document.addEventListener('click', function (e) {
            if (!menu.hidden && !menu.contains(e.target) && !bouton.contains(e.target)) fermer(false);
        });
    }

    /* 2. Recherche instantanée ---------------------------------------------
       300 ms après la dernière frappe, demande au serveur le fragment HTML
       des résultats (/recherche?q=...&partiel=1) et l'affiche sous la barre.
       AbortController annule la requête précédente si on tape encore : on
       n'affiche jamais d'anciens résultats par-dessus des récents. */
    function initialiserRecherche() {
        document.querySelectorAll('[data-recherche]').forEach(function (formulaire) {
            var champ = formulaire.querySelector('input[name="q"]');
            var zone = formulaire.querySelector('[data-resultats]');
            // Sur la page /recherche, les résultats initiaux sont remplacés par la zone dynamique.
            var initiaux = document.querySelector('[data-resultats-initiaux]');
            var minuteur = null;
            var requete = null;

            function chercher() {
                var texte = champ.value.trim();
                if (requete) requete.abort();

                if (texte.length === 0) {
                    zone.innerHTML = '';
                    if (initiaux) initiaux.hidden = true;
                    return;
                }

                requete = new AbortController();
                formulaire.setAttribute('aria-busy', 'true');

                var url = formulaire.action + '?partiel=1&q=' + encodeURIComponent(texte);
                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin',
                    signal: requete.signal
                })
                    .then(function (reponse) {
                        // Session expirée : on recharge pour revenir à la connexion.
                        if (reponse.status === 401 || reponse.redirected) { window.location.reload(); return null; }
                        if (!reponse.ok) throw new Error('HTTP ' + reponse.status);
                        return reponse.text();
                    })
                    .then(function (html) {
                        if (html === null) return;
                        zone.innerHTML = html;
                        if (initiaux) initiaux.hidden = true;
                        initialiserConfirmations(zone); // les boutons « Supprimer » ajoutés
                        // L'adresse suit la recherche : on peut la copier ou revenir en arrière.
                        if (initiaux) history.replaceState(null, '', formulaire.action + '?q=' + encodeURIComponent(texte));
                    })
                    .catch(function (erreur) {
                        if (erreur.name === 'AbortError') return;
                        zone.innerHTML = '<p class="recherche__message">La recherche a échoué. Vérifiez votre connexion et réessayez.</p>';
                    })
                    .finally(function () { formulaire.removeAttribute('aria-busy'); });
            }

            champ.addEventListener('input', function () {
                clearTimeout(minuteur);
                minuteur = setTimeout(chercher, 300);
            });

            // Entrée : résultat immédiat sans quitter la page.
            formulaire.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(minuteur);
                chercher();
            });
        });
    }

    /* 3. Listes liées : filière -> promotions et classes ; semestre -> classes
       Les listes marquées data-liee contiennent un <optgroup> par filière.
       - Choisir une filière (data-choix-filiere) ne garde que son groupe.
       - Choisir un semestre (data-choix-niveau) ne garde que les classes de
         la même année d'étude (data-niveau : S1-S2 = 1, S3-S4 = 2…).
       On reconstruit la liste à partir d'une copie de départ, plutôt que de
       masquer des options : c'est la seule méthode fiable sur iPhone. */
    function initialiserListesLiees() {
        var choixFiliere = document.querySelector('[data-choix-filiere]');
        var choixNiveau = document.querySelector('[data-choix-niveau]');
        var listes = Array.prototype.slice.call(document.querySelectorAll('select[data-liee]')).map(function (liste) {
            return {
                element: liste,
                groupes: Array.prototype.slice.call(liste.querySelectorAll('optgroup')).map(function (g) { return g.cloneNode(true); })
            };
        });
        if (listes.length === 0) return;

        function niveauChoisi() {
            if (!choixNiveau || !choixNiveau.selectedOptions[0]) return '';
            return choixNiveau.selectedOptions[0].getAttribute('data-niveau') || '';
        }

        function appliquer() {
            var filiere = choixFiliere ? choixFiliere.value : '';
            var niveau = niveauChoisi();

            listes.forEach(function (l) {
                var choisie = l.element.value;
                l.element.querySelectorAll('optgroup').forEach(function (g) { g.remove(); });

                l.groupes.forEach(function (modele) {
                    if (filiere !== '' && modele.getAttribute('data-filiere') !== filiere) return;
                    var groupe = modele.cloneNode(true);
                    groupe.querySelectorAll('option[data-niveau]').forEach(function (option) {
                        if (niveau !== '' && option.getAttribute('data-niveau') !== niveau) option.remove();
                    });
                    if (groupe.children.length > 0) l.element.appendChild(groupe);
                });

                // On garde le choix précédent s'il est encore proposé.
                l.element.value = choisie;
                if (l.element.value !== choisie) l.element.value = '';
            });
        }

        if (choixFiliere) choixFiliere.addEventListener('change', appliquer);
        if (choixNiveau) choixNiveau.addEventListener('change', appliquer);
        appliquer();
    }

    /* 4. Champ « Filière » du formulaire de compte --------------------------
       Affiché seulement si le rôle choisi est « chef de département » (RG03). */
    function initialiserChampRole() {
        var role = document.querySelector('[data-role]');
        if (!role) return;

        function appliquer() {
            document.querySelectorAll('[data-si-role]').forEach(function (bloc) {
                var visible = bloc.getAttribute('data-si-role') === role.value;
                bloc.hidden = !visible;
                bloc.querySelectorAll('select, input').forEach(function (champ) {
                    champ.disabled = !visible; // un champ désactivé n'est pas envoyé
                    champ.required = visible;
                });
            });
        }

        role.addEventListener('change', appliquer);
        appliquer();
    }

    /* 5. Confirmation avant une action irréversible (suppression, désactivation) */
    function initialiserConfirmations(racine) {
        (racine || document).querySelectorAll('form[data-confirmer]').forEach(function (formulaire) {
            if (formulaire.dataset.confirmationPrete) return; // déjà branché
            formulaire.dataset.confirmationPrete = '1';
            formulaire.addEventListener('submit', function (e) {
                if (!window.confirm(formulaire.getAttribute('data-confirmer'))) e.preventDefault();
            });
        });
    }

    /* 6. Listes de filtre envoyées dès qu'on change la valeur */
    function initialiserEnvoiAuto() {
        document.querySelectorAll('[data-envoi-auto]').forEach(function (liste) {
            liste.addEventListener('change', function () { liste.form.submit(); });
        });
    }

    /* 7. Contrôle de la taille du PDF avant l'envoi (le serveur revérifie) */
    function initialiserControleTaille() {
        document.querySelectorAll('input[type="file"][data-taille-max]').forEach(function (champ) {
            champ.addEventListener('change', function () {
                var max = parseInt(champ.getAttribute('data-taille-max'), 10);
                var fichier = champ.files[0];
                if (fichier && fichier.size > max) {
                    champ.setCustomValidity('Ce fichier dépasse ' + Math.round(max / 1048576) + ' Mo.');
                } else {
                    champ.setCustomValidity('');
                }
                champ.reportValidity();
            });
        });

        // Évite le double envoi d'un gros fichier (double clic).
        document.querySelectorAll('[data-envoi]').forEach(function (bouton) {
            bouton.form.addEventListener('submit', function () {
                setTimeout(function () {
                    bouton.disabled = true;
                    bouton.textContent = 'Envoi en cours…';
                }, 0);
            });
        });
    }

    /* 8. Aperçu du libellé d'une classe pendant la saisie (formulaire admin).
       Même règle que le modèle Classe : filière + année + « -spécialité » + « /groupe ».
       Simple aperçu : le libellé enregistré est toujours calculé par le serveur. */
    function initialiserApercuClasse() {
        var formulaire = document.querySelector('[data-apercu-classe]');
        if (!formulaire) return;
        var apercu = formulaire.querySelector('[data-apercu]');

        function codeChoisi(select) {
            var option = select.selectedOptions[0];
            return option ? (option.getAttribute('data-code') || '') : '';
        }

        function mettreAJour() {
            var filiere = codeChoisi(formulaire.querySelector('#filiere_id'));
            var niveau = formulaire.querySelector('#niveau').value;
            var specialite = codeChoisi(formulaire.querySelector('#specialite_id'));
            var groupe = formulaire.querySelector('#groupe').value.trim().toUpperCase();
            apercu.textContent = filiere
                ? filiere + niveau + (specialite ? '-' + specialite : '') + (groupe ? '/' + groupe : '')
                : '—';
        }

        formulaire.addEventListener('input', mettreAJour);
        formulaire.addEventListener('change', mettreAJour);
        mettreAJour();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initialiserMenu();
        initialiserRecherche();
        initialiserListesLiees();
        initialiserChampRole();
        initialiserConfirmations();
        initialiserEnvoiAuto();
        initialiserControleTaille();
        initialiserApercuClasse();
    });
})();
