(function (Drupal, once) {
  'use strict';

  const STATUS_CLASS_PREFIX = 'support-ticket-status--';

  /**
   * Triggers the Drupal AJAX handler bound to a form element.
   */
  function triggerAjax(element, eventName) {
    jQuery(element).trigger(eventName);
  }

  /**
   * Resolves the status color class for a select option.
   */
  function getStatusClass(option) {
    const fromClass = Array.from(option.classList).find((className) => className.startsWith(STATUS_CLASS_PREFIX));
    if (fromClass) {
      return fromClass;
    }
    return `${STATUS_CLASS_PREFIX}${option.value.replace(/-/g, '_')}`;
  }

  /**
   * Replaces a native status select with a compact, Jira-style picker.
   */
  function enhanceStatusSelect(select) {
    if (select.closest('.support-ticket-status-picker')) {
      return;
    }

    const options = Array.from(select.options);
    const isInteractive = !select.disabled && options.length > 1;
    const wrapper = document.createElement('div');
    wrapper.className = 'support-ticket-status-picker';

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'support-ticket-status-picker__trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    if (!isInteractive) {
      trigger.disabled = true;
      trigger.setAttribute('aria-disabled', 'true');
    }

    const label = document.createElement('span');
    label.className = 'support-ticket-status-picker__label';
    trigger.appendChild(label);

    let caret = null;
    if (isInteractive) {
      caret = document.createElement('span');
      caret.className = 'support-ticket-status-picker__caret';
      caret.setAttribute('aria-hidden', 'true');
      caret.textContent = '\u25BE';
      trigger.appendChild(caret);
    }

    const menu = document.createElement('ul');
    menu.className = 'support-ticket-status-picker__menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;

    const statusClasses = [
      `${STATUS_CLASS_PREFIX}open`,
      `${STATUS_CLASS_PREFIX}in_progress`,
      `${STATUS_CLASS_PREFIX}resolved`,
      `${STATUS_CLASS_PREFIX}closed`,
      `${STATUS_CLASS_PREFIX}cancelled`,
    ];

    function clearStatusClasses(element) {
      element.classList.remove(...statusClasses);
    }

    function updateTrigger() {
      const selected = select.options[select.selectedIndex];
      if (!selected) {
        return;
      }
      clearStatusClasses(trigger);
      trigger.classList.add(getStatusClass(selected));
      label.textContent = selected.textContent;
    }

    function closeMenu() {
      menu.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
      wrapper.classList.remove('is-open');
    }

    function openMenu() {
      menu.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      wrapper.classList.add('is-open');
    }

    function toggleMenu(event) {
      event.preventDefault();
      event.stopPropagation();
      if (menu.hidden) {
        openMenu();
      }
      else {
        closeMenu();
      }
    }

    options.forEach((option) => {
      const item = document.createElement('li');
      item.className = 'support-ticket-status-picker__item';
      item.setAttribute('role', 'option');

      const optionButton = document.createElement('button');
      optionButton.type = 'button';
      optionButton.className = `support-ticket-status-picker__option ${getStatusClass(option)}`;
      optionButton.textContent = option.textContent;
      optionButton.dataset.value = option.value;

      optionButton.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (option.value === select.value) {
          closeMenu();
          return;
        }
        jQuery(select).val(option.value);
        updateTrigger();
        closeMenu();
        triggerAjax(select, 'change');
      });

      item.appendChild(optionButton);
      menu.appendChild(item);
    });

    const formItem = select.closest('.form-item');
    if (formItem) {
      formItem.classList.add('support-ticket-status-form__item');
      formItem.insertBefore(wrapper, select);
    }
    else {
      select.parentNode.insertBefore(wrapper, select);
    }

    wrapper.appendChild(trigger);
    if (isInteractive) {
      wrapper.appendChild(menu);
      trigger.addEventListener('click', toggleMenu);

      document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
          closeMenu();
        }
      });

      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.hidden) {
          closeMenu();
          trigger.focus();
        }
      });
    }

    wrapper.appendChild(select);
    select.classList.add('support-ticket-status-select--native', 'visually-hidden');
    select.setAttribute('tabindex', '-1');
    select.setAttribute('aria-hidden', 'true');

    updateTrigger();
  }

  Drupal.behaviors.supportTicketInlineAutoSubmit = {
    weight: 100,
    attach(context) {
      once('support-ticket-inline-number', '[data-ticket-auto-submit="number"]', context).forEach((input) => {
        const debounced = Drupal.debounce(() => {
          if (input.value === '') {
            return;
          }
          if (typeof input.reportValidity === 'function' && !input.reportValidity()) {
            return;
          }
          triggerAjax(input, 'change');
        }, 350);
        input.addEventListener('input', debounced);
      });

      once('support-ticket-status-select', '[data-support-ticket-status-select]', context).forEach((select) => {
        enhanceStatusSelect(select);
      });
    },
  };
})(Drupal, once);
