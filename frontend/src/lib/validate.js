// Kleine Formular-Prüfung (ersetzt die Vueform-Regeln required, email, max).
//
// Verwendung:
//   const errors = validate(values, {
//     email: { label: 'E-Mail', required: true, email: true },
//     remarks: { label: 'Sonstige Anmerkungen', maxLength: 255 },
//     departure: { label: 'Abfahrtszeit (ca.)', required: true, min: '2026-08-14T12:00', max: '2026-08-15T20:00' },
//   })
//   → { email: 'E-Mail muss ausgefüllt werden.' }   (leeres Objekt = alles in Ordnung)
//
// maxLength: höchste Zeichenzahl. min/max: erlaubter Bereich für Datumswerte (JJJJ-MM-TTTHH:MM).

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const formatDateTime = (value) => {
  const d = new Date(value);
  const time = d.toLocaleTimeString('de-AT', { hour: '2-digit', minute: '2-digit' });
  return `${d.getDate()}.${d.getMonth() + 1}. ${time}`;
};

export const validate = (values, rules) => {
  const errors = {};

  for (const [name, rule] of Object.entries(rules)) {
    const raw = values[name];
    const value = raw === null || raw === undefined ? '' : String(raw).trim();

    if (rule.required && value === '') {
      errors[name] = `${rule.label} muss ausgefüllt werden.`;
      continue;
    }

    if (value === '') {
      continue;
    }

    if (rule.email && !EMAIL.test(value)) {
      errors[name] = `${rule.label} muss eine gültige E-Mail-Adresse sein.`;
    } else if (rule.maxLength && value.length > rule.maxLength) {
      errors[name] = `${rule.label} darf maximal ${rule.maxLength} Zeichen haben.`;
    } else if (rule.min && rule.max && (value < rule.min || value > rule.max)) {
      // Datumswerte im Format JJJJ-MM-TTTHH:MM lassen sich als Text vergleichen
      errors[name] = `${rule.label} muss zwischen ${formatDateTime(rule.min)} und ${formatDateTime(rule.max)} liegen.`;
    }
  }

  return errors;
};

export const hasErrors = (errors) => Object.keys(errors).length > 0;
