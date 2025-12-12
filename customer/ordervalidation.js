
/*  ORDER FORM: COST + VALIDATION */
   
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('order_form');
  const TOTAL_INPUT = document.getElementById('total_price');

  // ----- Customer Details -----
  const nameInput       = document.getElementById('CustomerName');
  const emailInput      = document.getElementById('CustomerEmail');
  const phoneInput      = document.getElementById('CustomerPhoneNo');
  const orderTypeInput  = document.getElementById("order_type");
  const addressInput    = document.getElementById("address");

  const nameError       = document.getElementById('nameError');
  const emailError      = document.getElementById('emailError');
  const phoneError      = document.getElementById('phonenoError');
  const orderTypeError  = document.getElementById('ordertypeError');
  const addressError    = document.getElementById('addressError');

  // ----- Menu Items -----
  const ITEMS = ['gcs', 'vs', 'ss', 'cr', 'laksa', 'fs', 'bs', 'bb', 'mm'];
  const ITEM_NAMES = {
    gcs:'Grilled Chicken Salad', vs:'Vegetarian Salad', ss:'Salmon Salad',
    cr:'Chicken Rice', laksa:'Laksa', fs:'Fish Soup',
    bs:'Blueberry Smoothie', bb:'Banana Boost', mm:'Mango Magic'
  };
  const MAX_QTY = 10;

  // Locate submit button (works for <button> or <input type="submit">)
  const submitBtn =
    form.querySelector('#checkout_btn') ||
    form.querySelector('button[type="submit"], input[type="submit"]');

  // ---------- Helpers ----------
  function money(n) { return '$' + (Number(n) || 0).toFixed(2); }

  function safeQty(val) {
    if (val === '' || val === null) return 0;
    const n = Number(val);
    return Number.isInteger(n) && n >= 0 ? n : 0;
  }

  // SG phone: optional +65, 8 digits, mobile starts with 8 or 9
  function isValidSGPhone(raw) {
    const digits = raw.replace(/\s|-/g, '');
    const m = digits.match(/^(?:\+?65)?(\d{8})$/);
    if (!m) return false;
    const local = m[1];
    return /^[89]\d{7}$/.test(local);
  }

  // ---------- Cost computation ----------
  function computeCost() {
    let total = 0;

    ITEMS.forEach((item) => {
      // Regular
      const rCheck = document.getElementById(item + '_regular_check');
      const rQtyEl = document.getElementById(item + '_regular_qty');
      const rSubEl = document.getElementById(item + '_regular_subtotal');

      const rQty  = safeQty(rQtyEl?.value);
      const rCost = rCheck?.checked ? Number(rCheck.value) : 0;
      const rSub  = rQty * rCost;
      if (rSubEl) rSubEl.value = money(rSub);
      total += rSub;

      // Upsize
      const uCheck = document.getElementById(item + '_upsize_check');
      const uQtyEl = document.getElementById(item + '_upsize_qty');
      const uSubEl = document.getElementById(item + '_upsize_subtotal');

      const uQty  = safeQty(uQtyEl?.value);
      const uCost = uCheck?.checked ? Number(uCheck.value) : 0;
      const uSub  = uQty * uCost;
      if (uSubEl) uSubEl.value = money(uSub);
      total += uSub;
    });

    if (TOTAL_INPUT) TOTAL_INPUT.value = money(total);
  }

  // ---------- Guard qty input ----------
  function bindQtyGuards(el, labelText) {
    if (!el) return;

    el.addEventListener('keydown', (e) => {
      const blocked = ['-', '+', 'e', 'E'];
      if (blocked.includes(e.key)) e.preventDefault();
    });

    el.addEventListener('input', () => {
      let v = el.value.trim();
      if (v === '') { computeCost(); updateCheckoutState(); return; } // NEW

      const num = Number(v);
      if (num < 0 || !Number.isInteger(num)) {
        el.value = '';
      } else if (num > MAX_QTY) {
        el.value = String(MAX_QTY);
      }
      computeCost();
      updateCheckoutState(); // NEW
    });

    el.addEventListener('blur', () => {
      if (el.value !== '') el.value = String(Number(el.value));
    });
  }

  // ---------- Validate order (with alerts) ----------
  function validateOrder() {
    let hasOrder = false;

    for (const item of ITEMS) {
      const name = ITEM_NAMES[item];

      // Regular
      const rQtyEl   = document.getElementById(item + '_regular_qty');
      const rCheckEl = document.getElementById(item + '_regular_check');
      const rQtyRaw  = rQtyEl?.value ?? '';
      if (rQtyRaw !== '') {
        const n = Number(rQtyRaw);
        if (!Number.isInteger(n) || n < 0 || n > MAX_QTY) {
          alert(`Please enter a whole number between 0 and ${MAX_QTY} for ${name} (Regular).`);
          rQtyEl?.focus();
          return false;
        }
        if (n > 0 && !rCheckEl?.checked) {
          alert(`Please tick the Regular checkbox for ${name} to confirm the price.`);
          rCheckEl?.focus();
          return false;
        }
        if (n > 0) hasOrder = true;
      }

      // Upsize
      const uQtyEl   = document.getElementById(item + '_upsize_qty');
      const uCheckEl = document.getElementById(item + '_upsize_check');
      const uQtyRaw  = uQtyEl?.value ?? '';
      if (uQtyRaw !== '') {
        const n = Number(uQtyRaw);
        if (!Number.isInteger(n) || n < 0 || n > MAX_QTY) {
          alert(`Please enter a whole number between 0 and ${MAX_QTY} for ${name} (Upsized).`);
          uQtyEl?.focus();
          return false;
        }
        if (n > 0 && !uCheckEl?.checked) {
          alert(`Please tick the Upsized checkbox for ${name} to confirm the price.`);
          uCheckEl?.focus();
          return false;
        }
        if (n > 0) hasOrder = true;
      }
    }

    if (!hasOrder) {
      alert('Please order at least one item.');
      return false;
    }

    computeCost();
    return true;
  }

  // ---------- SILENT order check (no alerts)  // NEW ----------
  function orderIsValidSilent() {
    let hasOrder = false;

    for (const item of ITEMS) {
      const rQtyEl   = document.getElementById(item + '_regular_qty');
      const rCheckEl = document.getElementById(item + '_regular_check');
      const uQtyEl   = document.getElementById(item + '_upsize_qty');
      const uCheckEl = document.getElementById(item + '_upsize_check');

      // Regular
      if (rQtyEl && rQtyEl.value !== '') {
        const n = Number(rQtyEl.value);
        if (!Number.isInteger(n) || n < 0 || n > MAX_QTY) return false;
        if (n > 0 && !rCheckEl?.checked) return false;
        if (n > 0) hasOrder = true;
      }

      // Upsize
      if (uQtyEl && uQtyEl.value !== '') {
        const n = Number(uQtyEl.value);
        if (!Number.isInteger(n) || n < 0 || n > MAX_QTY) return false;
        if (n > 0 && !uCheckEl?.checked) return false;
        if (n > 0) hasOrder = true;
      }
    }

    return hasOrder;
  }

  // ---------- Address enable/disable ----------
  function toggleAddress() {
    const orderType = (orderTypeInput.value || "").trim();
    const isDelivery = orderType === "Delivery";
    addressInput.disabled = !isDelivery;
    addressInput.required = isDelivery;

    if (!isDelivery) {
      addressInput.value = "";
      addressError.textContent = "";
    }
  }

  // ---------- Validate customer details (writes messages) ----------
  function validateCustomer() {
    nameError.textContent       = '';
    emailError.textContent      = '';
    phoneError.textContent      = '';
    orderTypeError.textContent  = '';
    addressError.textContent    = '';

    let ok = true;

    const name = nameInput.value.trim();
    if (!/^[A-Za-z][A-Za-z .'-]{1,}$/.test(name)) {
      nameError.textContent = 'Please enter your full name (letters, spaces, \'- . allowed).';
      ok = false;
    }

    const email = emailInput.value.trim();
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    if (!emailPattern.test(email)) {
      emailError.textContent = 'Please enter a valid email address (e.g. user@mail.com).';
      ok = false;
    }

    const phone = phoneInput.value.trim();
    if (!isValidSGPhone(phone)) {
      phoneError.textContent = 'Enter a valid SG mobile (e.g. 91234567 or +65 9123 4567).';
      ok = false;
    }

    const orderType = orderTypeInput.value.trim();
    if (orderType === "") {
      orderTypeError.textContent = 'Please select an order type.';
      ok = false;
    }

    const addr = addressInput.value.trim();
    if (orderType === "Delivery") {
      if (addr === "") {
        addressError.textContent = "Please enter your delivery address.";
        ok = false;
      } else if (addr.length < 5) {
        addressError.textContent = "Please enter a valid address (min 5 characters).";
        ok = false;
      }
    }

    return ok;
  }

  // ---------- SILENT customer check ----------
  function customerIsValidSilent() {
    const name  = nameInput.value.trim();
    const email = emailInput.value.trim();
    const phone = phoneInput.value.trim();
    const type  = orderTypeInput.value.trim();
    const addr  = addressInput.value.trim();

    const nameOk  = /^[A-Za-z][A-Za-z .'-]{1,}$/.test(name);
    const emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
    const phoneOk = isValidSGPhone(phone);
    const typeOk  = type !== '';
    const addrOk  = (type !== 'Delivery') || (addr.length >= 5);

    return nameOk && emailOk && phoneOk && typeOk && addrOk;
  }

  // ---------- Bind qty guards & compute on changes ----------
  ITEMS.forEach((item) => {
    const rCheck = document.getElementById(item + '_regular_check');
    const rQty   = document.getElementById(item + '_regular_qty');
    const uCheck = document.getElementById(item + '_upsize_check');
    const uQty   = document.getElementById(item + '_upsize_qty');

    rCheck?.addEventListener('change', () => { computeCost(); updateCheckoutState(); }); // NEW
    uCheck?.addEventListener('change', () => { computeCost(); updateCheckoutState(); }); // NEW
    bindQtyGuards(rQty, `${ITEM_NAMES[item]} (Regular)`);
    bindQtyGuards(uQty, `${ITEM_NAMES[item]} (Upsized)`);
  });

  // Recompute initially
  computeCost();

  // Live-validate customer fields
  nameInput.addEventListener('input',  () => { validateCustomer(); updateCheckoutState(); }); // NEW
  emailInput.addEventListener('input', () => { validateCustomer(); updateCheckoutState(); }); // NEW
  phoneInput.addEventListener('input', () => { validateCustomer(); updateCheckoutState(); }); // NEW

  toggleAddress();
  orderTypeInput.addEventListener('change', () => {
    toggleAddress();
    validateCustomer();
    updateCheckoutState(); // NEW
  });
  addressInput.addEventListener('input', () => { validateCustomer(); updateCheckoutState(); }); // NEW

  // ---------- Enable/disable Checkout button live ----------
  function updateCheckoutState() {
    if (!submitBtn) return;
    const ok = customerIsValidSilent() && orderIsValidSilent();
    submitBtn.disabled = !ok;
    submitBtn.setAttribute('aria-disabled', String(!ok));
    submitBtn.classList.toggle('is-disabled', !ok);
  }
  updateCheckoutState(); // initial state

  // ---------- Submit ----------
  form.addEventListener('submit', function (e) {
    const okCustomer = validateCustomer(); // shows messages
    const okOrder    = validateOrder();    // shows messages
    if (!okCustomer || !okOrder) {
      e.preventDefault();
      const firstErr = [nameError, emailError, phoneError, orderTypeError, addressError].find(s => s.textContent !== '');
      if (firstErr) firstErr.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  });
});


