      {
        const field = document.getElementById(@json($fieldId));
        const normalize = value => value
          .replace(/[０-９]/g, digit => String.fromCharCode(digit.charCodeAt(0) - 0xFEE0))
          .replace(/[^0-9]/g, '')
          .slice(0, 4);

        function normalizeYear(event) {
          if (event.isComposing) return;
          const digits = normalize(field.value);
          if (digits === field.value) return;

          const caret = normalize(field.value.slice(0, field.selectionStart)).length;
          field.value = digits;
          field.setSelectionRange(caret, caret);
        }

        field.addEventListener('input', normalizeYear);
        field.addEventListener('compositionend', normalizeYear);
      }
