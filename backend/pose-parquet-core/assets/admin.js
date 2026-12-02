(function () {
  'use strict';
  var t = window.ppAdmin || {};

  document.querySelectorAll('[data-pp-couverture]').forEach(function (bloc) {
    var champ = bloc.querySelector('[data-pp-couverture-id]');
    var apercu = bloc.querySelector('[data-pp-couverture-apercu]');
    var choisir = bloc.querySelector('[data-pp-choisir]');
    var retirer = bloc.querySelector('[data-pp-retirer]');
    var cadre = null;

    function montrer(url) {
      apercu.textContent = '';
      if (url) {
        var img = document.createElement('img');
        img.src = url;
        img.alt = '';
        apercu.appendChild(img);
      } else {
        var vide = document.createElement('span');
        vide.className = 'adm-image__vide' + (bloc.classList.contains('adm-image--ligne') ? '' : ' adm-image__vide--alerte');
        vide.textContent = t.manquante || 'Image manquante';
        apercu.appendChild(vide);
      }
      if (retirer) retirer.hidden = !url;
      var libelle = choisir && choisir.querySelector('[data-pp-choisir-texte]');
      if (libelle) libelle.textContent = url ? t.remplacer : t.choisir;
    }

    if (choisir && window.wp && wp.media) {
      choisir.addEventListener('click', function () {
        if (!cadre) {
          cadre = wp.media({
            title: t.choisir || 'Choisir une image',
            button: { text: t.utiliser || 'Utiliser cette image' },
            library: { type: 'image' },
            multiple: false,
          });
          cadre.on('open', function () {
            var id = parseInt(champ.value, 10);
            if (id) {
              var piece = wp.media.attachment(id);
              piece.fetch();
              cadre.state().get('selection').reset([piece]);
            }
          });
          cadre.on('select', function () {
            var piece = cadre.state().get('selection').first().toJSON();
            champ.value = String(piece.id);
            var taille = (piece.sizes && (piece.sizes.large || piece.sizes.medium_large || piece.sizes.full)) || piece;
            montrer(taille.url);
          });
        }
        cadre.open();
      });
    }
    if (retirer) {
      retirer.addEventListener('click', function () {
        champ.value = '0';
        montrer('');
      });
    }
  });

  document.querySelectorAll('[data-adm-compteur]').forEach(function (champ) {
    var max = parseInt(champ.getAttribute('data-adm-compteur'), 10) || 60;
    var badge = document.createElement('span');
    badge.className = 'adm-compteur';
    var libelle = champ.id && document.querySelector('label[for="' + champ.id + '"]');
    (libelle || champ).insertAdjacentElement(libelle ? 'beforeend' : 'afterend', badge);
    var maj = function () {
      var n = champ.value.length;
      badge.textContent = n + ' / ' + max;
      badge.classList.toggle('adm-compteur--trop', n > max);
    };
    champ.addEventListener('input', maj);
    maj();
  });

  document.querySelectorAll('[data-adm-confirmer]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-adm-confirmer'))) e.preventDefault();
    });
  });



  document.querySelectorAll('[data-pp-publier]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var b = form.querySelector('button');
      if (b) { b.disabled = true; b.lastChild.textContent = 'Publication en cours…'; }
    });
  });
  if (document.querySelector('[data-pp-publication="en_cours"]')) {
    setTimeout(function () { window.location.reload(); }, 3000);
  }



  var formulaireArticle = document.getElementById('post');
  var corps = document.getElementById('content');
  if (formulaireArticle && corps && document.querySelector('input[name="pp_contenu_nonce"]')) {
    var corpsInitial = corps.value;
    formulaireArticle.addEventListener('submit', function () {
      var ed = window.tinymce && window.tinymce.get('content');
      var visuel = ed && !ed.isHidden();
      var modifie = visuel ? ed.isDirty() : corps.value !== corpsInitial;
      var champ = formulaireArticle.querySelector('input[name="pp_corps_inchange"]');
      if (!champ) {
        champ = document.createElement('input');
        champ.type = 'hidden';
        champ.name = 'pp_corps_inchange';
        formulaireArticle.appendChild(champ);
      }
      champ.value = modifie ? '' : '1';
    });
  }



  document.querySelectorAll('fieldset.adm-structure > legend').forEach(function (legende) {
    var section = legende.parentNode;
    var bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'adm-structure__bascule';
    bouton.setAttribute('aria-expanded', 'true');
    while (legende.firstChild) bouton.appendChild(legende.firstChild);
    var chevron = document.createElement('span');
    chevron.className = 'dashicons dashicons-arrow-up-alt2';
    chevron.setAttribute('aria-hidden', 'true');
    bouton.appendChild(chevron);
    legende.appendChild(bouton);
    bouton.addEventListener('click', function () {
      var replie = section.classList.toggle('adm-structure--replie');
      bouton.setAttribute('aria-expanded', replie ? 'false' : 'true');
      chevron.className = 'dashicons ' + (replie ? 'dashicons-arrow-down-alt2' : 'dashicons-arrow-up-alt2');
    });
  });

  var recherche = document.querySelector('#post-search-input');
  if (recherche && t.recherche && t.recherche !== '…') recherche.placeholder = t.recherche;

  document.querySelectorAll('[data-pp-ordre]').forEach(function (liste) {
    var carte = liste.parentNode;
    var valeur = carte.querySelector('[data-pp-ordre-valeur]');
    var annonce = carte.querySelector('[data-pp-ordre-annonce]');
    var tenu = null;

    function lignes() {
      return Array.prototype.slice.call(liste.querySelectorAll('[data-cle]'));
    }

    function maj(ligne) {
      var toutes = lignes();
      valeur.value = toutes.map(function (l) { return l.getAttribute('data-cle'); }).join(',');
      toutes.forEach(function (l, i) {
        l.querySelector('[data-pp-monter]').disabled = i === 0;
        l.querySelector('[data-pp-descendre]').disabled = i === toutes.length - 1;
      });
      if (ligne && annonce) {
        var nom = ligne.querySelector('.adm-ordre__nom').textContent;
        annonce.textContent = nom + ' : position ' + (toutes.indexOf(ligne) + 1) + ' sur ' + toutes.length;
      }
    }

    liste.addEventListener('click', function (e) {
      var bouton = e.target.closest('[data-pp-monter], [data-pp-descendre]');
      if (!bouton) return;
      var ligne = bouton.closest('[data-cle]');
      if (bouton.hasAttribute('data-pp-monter') && ligne.previousElementSibling) {
        liste.insertBefore(ligne, ligne.previousElementSibling);
      } else if (bouton.hasAttribute('data-pp-descendre') && ligne.nextElementSibling) {
        liste.insertBefore(ligne.nextElementSibling, ligne);
      }
      maj(ligne);
      bouton.focus();
    });

    liste.addEventListener('dragstart', function (e) {
      tenu = e.target.closest('[data-cle]');
      if (!tenu) return;
      tenu.classList.add('adm-ordre__ligne--tenue');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', tenu.getAttribute('data-cle'));
    });

    liste.addEventListener('dragover', function (e) {
      if (!tenu) return;
      e.preventDefault();
      var cible = e.target.closest('[data-cle]');
      if (!cible || cible === tenu) return;
      var r = cible.getBoundingClientRect();
      liste.insertBefore(tenu, e.clientY < r.top + r.height / 2 ? cible : cible.nextElementSibling);
    });

    liste.addEventListener('drop', function (e) {
      if (tenu) e.preventDefault();
    });

    liste.addEventListener('dragend', function () {
      if (!tenu) return;
      tenu.classList.remove('adm-ordre__ligne--tenue');
      maj(tenu);
      tenu = null;
    });

    maj(null);
  });
})();
