// ΕΛΕΓΧΟΙ ΣΤΟΝ BROWSER ΓΙΑ ΤΙΣ ΦΟΡΜΕΣ ΤΟΥ Β' ΜΕΡΟΥΣ. Ο SERVER ΤΟΥΣ ΕΠΑΝΑΛΑΜΒΑΝΕΙ.
(function () {
  'use strict';

  // ΚΑΤΑΧΩΡΙΣΗ ΚΑΝΟΝΩΝ ΜΕ ΤΟΥΣ ΑΠΑΙΤΟΥΜΕΝΟΥΣ ΕΛΕΓΧΟΥΣ ΕΓΚ. ΓΙΑ ΔΗΜΙΟΥΡΓΙΑ/ΕΠΕΞΕΡΓΑΣΙΑ ΑΝΤΙΤΥΠΟΥ ΚΛΠ. //
  
  var rules = {
    inventory: function (v) {
      return /^BK-\d{4}$/.test(v.toUpperCase()) || 'Ο κωδικός αντιτύπου έχει τη μορφή BK-0001.';
    },

    title: function (v) {
      return (v.length >= 1 && v.length <= 200) || 'Ο τίτλος είναι υποχρεωτικός (έως 200 χαρακτήρες).';
    },

    author: function (v) {
      return (v.length >= 1 && v.length <= 150) || 'Ο συγγραφέας είναι υποχρεωτικός (έως 150 χαρακτήρες).';
    },

    category: function (v) {
      return v.length <= 60 || 'Η κατηγορία έχει έως 60 χαρακτήρες.';
    },

    shelf: function (v) {
      return v === '' || /^[A-Za-zΑ-Ωα-ω0-9-]{1,30}$/.test(v) || 'Το ράφι έχει έως 30 χαρακτήρες (γράμματα, αριθμοί, παύλα).';
    },


    isbn: function (v) {


      if (v === '') {
        return true;
      }

      // ΑΡΧΗ ΕΠΙΛΟΓΗΣ ΓΙΑ ISBN ΚΩΔΙΚΟΠΟΙΗΣΗ ΧΑΡΑΚΤΗΡΩΝ ΜΕ ΧΡΗΣΗ ΤΗΣ JS. ΛΟΓΟΥΣ ΑΣΦΑΛΕΙΑΣ //
      var compact = v.toUpperCase().replace(/-/g, '');
      var ok = /^[0-9X-]+$/.test(v.toUpperCase()) && (/^\d{9}[\dX]$/.test(compact) || /^\d{13}$/.test(compact));
      return ok || 'Το ISBN, αν συμπληρωθεί, είναι 10 ή 13 ψηφία.';


    },

    // ΕΜΦΑΝΙΣΗ ΥΠΟΧΡΕΩΤΙΚΟΥ ΠΕΔΙΟΥ ΑΝ ΔΕΝ ΕΧΕΙ ΣΥΜΠΛΗΡΩΘΕΙ ΚΑΙ ΠΑΤΗΘΕΙ ΥΠΟΒΟΛΗ //
    required: function (v) {
      return v !== '' || 'Το πεδίο είναι υποχρεωτικό.';
    }


  };

  // ΣΥΝΑΡΤΗΣΗ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΟΥ ΣΥΓΚΕΚΡΙΜΕΝΟΥ ΣΦΑΛΜΑΤΟΣ ΜΕ ΚΑΤΑΛΛΗΛΗ ΕΜΦΑΝΙΣΗ //
  function showError(input, message) {
    var field = input.closest('.field');
    var box = field && field.querySelector('.error');

    if (box) {
      box.textContent = message || '';
    }

    input.classList.toggle('invalid', !!message);
    input.setAttribute('aria-invalid', message ? 'true' : 'false');

  }

  // ΣΥΝΑΡΤΗΣΗ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΗΣ ΕΠΙΤΥΧΙΑΣ ΤΗΣ ΔΗΜΙΟΥΡΓΙΑΣ Ή ΕΠΕΞΕΡΓΑΣΙΑΣ ΤΟΥ //
  function check(input) {

    var rule = rules[input.dataset.rule];

    if (!rule) {

      return true;
    }

    var value =input.value.trim();
    var result = rule(value);
    showError(input, result === true ? '' : result);

    return result === true;

  }

  // ΑΠΟ ΕΔΩ ΓΙΝΟΝΤΑΙ ΟΙ ΕΛΕΓΧΟΙ ΓΙΑ ΤΟΥΣ ΚΑΝΟΝΕΣ ΚΑΙ ΠΩΣ ΣΥΝΔΕΟΝΤΑΙ ΜΕ ΤΗΝ ΒΙΒΛΙΟΘΗΚΗ (ΚΑΤΑΧΩΡΟΥΝΤΑΙ ΑΛΛΑΓΕΣ ΚΑΙ ΑΝΤΙΚΕΙΜΕΝΑ) //
  document.querySelectorAll('form[data-validate-lib]').forEach(function (form) {
    var inputs = Array.prototype.slice.call(form.querySelectorAll('[data-rule]'));

  
    inputs.forEach(function (input) {

      // ΕΛΕΓΧΟΣ ΓΙΑ ΟΤΑΝ ΦΕΥΓΕΙ Ο ΧΡΗΣΤΗΣ ΑΠΟ ΤΟ ΠΕΔΙΟ //
      input.addEventListener('blur', function () {

        if (input.value !== '') {
          check(input);
        }


      });

      // ΕΝΕΡΓΟΠΟΙΗΣΗ ΣΥΝΕΧΟΥΣ ΕΛΕΓΧΟΥ ΓΙΑ ΚΑΘΕ ΦΟΡΑ ΠΟΥ ΠΛΗΚΤΡΟΛΟΓΕΙΤΑΙ ΚΑΤΙ ΑΠΟ ΤΟΝ ΧΡΗΣΤΗ //
      input.addEventListener('input', function () {
        if (input.classList.contains('invalid')) {
          check(input);
        }


      });

      // ΕΝΑΡΞΗ ΕΛΕΓΧΟΥ ΓΙΑ ΟΠΟΙΟΔΗΠΟΤΕ ΑΛΛΑΓΗ ΠΕΔΙΟΥ ΠΟΥ ΓΙΝΕΤΑΙ ΑΠΟ ΤΟΝ ΧΡΗΣΤΗ //
      input.addEventListener('change', function () {
        if (input.classList.contains('invalid')) {
          check(input);
        }

        
      });
    });

    // ΕΛΕΓΧΟΣ ΟΛΩΝ ΤΩΝ ΠΕΔΙΩΝ ΑΝΕΞΑΙΡΕΤΩΣ ΚΑΤΑ ΤΗΝ ΥΠΟΒΟΛΗ ΤΟΥ ΧΡΗΣΤΗ //
    form.addEventListener('submit', function (event) {
      var firstInvalid = null;


      // ΕΛΕΓΧΟΙ IF ΓΙΑ ΝΑ ΟΠΟΙΟΔΗΠΟΤΕ ΠΕΔΙΟ ΣΠΑΣΕΙ ΤΟΥΣ ΕΛΕΓΧΟΥΣ ΚΑΙ ΠΑΡΑΒΙΑΣΕΙ ΤΟΥΣ ΚΑΝΟΝΕΣ //
      inputs.forEach(function(input) {

        if (!check(input) && !firstInvalid) {
          firstInvalid = input;
        }


      });


      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }

    });
  });

  // ΕΔΩ ΕΛΕΓΧΕΙ ΟΛΕΣ ΤΙΣ ΦΟΡΜΕΣ ΠΟΥ ΥΠΟΒΑΛΛΟΝΤΑΙ ΑΠΟ ΤΟ CONFIRM ΚΑΙ ΟΤΑΝ ΓΙΝΕΤΑΙ CANCEL ΑΚΥΡΩΝΕΤΑΙ Η ΥΠΟΒΟΛΗ ΤΗΣ ΦΟΡΜΑΣ //
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {

    form.addEventListener('submit', function (event) {

      // ΑΚΥΡΩΣΗ ΤΗΣ ΜΕ ΤΗΝ preventDefault() (camelcase) //
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }


    });
  });

})();