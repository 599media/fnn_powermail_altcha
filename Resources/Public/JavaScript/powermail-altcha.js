/**
 * Gives the checkbox of every Altcha widget a name and the error container of the powermail field,
 * so powermail can show its validation message next to the widget.
 * (Was an inline script in the field partial: nested braces there broke Fluid's parsing of the partial.)
 */
(() => {
  const prepareWidget = (widget) => {
    const apply = () => {
      widget.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
        checkbox.setAttribute('name', checkbox.id || 'altcha-checkbox-' + Math.floor(Math.random() * 90000 + 10000));
        checkbox.setAttribute('data-powermail-errors-container', widget.getAttribute('data-powermail-error-container'));
      });
    };
    apply();
    widget.addEventListener('load', apply);
  };

  const init = () => document.querySelectorAll('altcha-widget').forEach(prepareWidget);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
