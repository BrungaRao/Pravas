// ============================================
// BUS TICKET RESERVATION SYSTEM - MAIN JS
// ============================================

$(document).ready(function () {

  // === SEAT SELECTION ===
  let selectedSeats = [];
  const maxSeats = 6;

  $(document).on('click', '.seat-available', function () {
    const seatNum = $(this).data('seat');
    if ($(this).hasClass('seat-selected')) {
      // Deselect
      selectedSeats = selectedSeats.filter(s => s !== seatNum);
      $(this).removeClass('seat-selected').addClass('seat-available');
    } else {
      if (selectedSeats.length >= maxSeats) {
        showToast('You can select maximum ' + maxSeats + ' seats', 'warning');
        return;
      }
      selectedSeats.push(seatNum);
      $(this).removeClass('seat-available').addClass('seat-selected');
    }
    updateSeatSummary();
  });

  function updateSeatSummary() {
    const count = selectedSeats.length;
    const fare = parseFloat($('#base-fare').val() || 0);
    const total = (fare * count).toFixed(2);
    $('#selected-seats-display').text(count > 0 ? selectedSeats.join(', ') : 'None');
    $('#seat-count').text(count);
    $('#total-fare').text('₹' + (count > 0 ? total : '0.00'));
    $('#selected-seats-input').val(selectedSeats.join(','));
    $('#num-seats-input').val(count);
    if (count > 0) {
      $('#proceed-btn').prop('disabled', false).removeClass('opacity-50');
    } else {
      $('#proceed-btn').prop('disabled', true).addClass('opacity-50');
    }
  }

  // === SEARCH FORM SWAP CITIES ===
  $('#swap-cities').on('click', function () {
    const from = $('#from').val();
    const to = $('#to').val();
    $('#from').val(to);
    $('#to').val(from);
    $(this).css('transform', 'rotate(180deg)');
    setTimeout(() => $(this).css('transform', 'rotate(0deg)'), 400);
  });

  // === SET MIN DATE TO TODAY ===
  const today = new Date().toISOString().split('T')[0];
  if ($('#journey-date').length) {
    $('#journey-date').attr('min', today);
    if (!$('#journey-date').val()) {
      $('#journey-date').val(today);
    }
  }

  // === FILTER BUS RESULTS ===
  $('#filter-type').on('change', function () {
    filterBuses();
  });

  $('#sort-by').on('change', function () {
    sortBuses($(this).val());
  });

  function filterBuses() {
    const type = $('#filter-type').val();
    $('.bus-card').each(function () {
      if (!type || $(this).data('type') === type) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  }

  function sortBuses(by) {
    const container = $('#bus-results');
    const cards = container.find('.bus-card').get();
    cards.sort(function (a, b) {
      if (by === 'price') {
        return parseFloat($(a).data('price')) - parseFloat($(b).data('price'));
      } else if (by === 'departure') {
        return $(a).data('departure').localeCompare($(b).data('departure'));
      } else if (by === 'seats') {
        return parseInt($(b).data('seats')) - parseInt($(a).data('seats'));
      }
    });
    $.each(cards, function (i, card) {
      container.append(card);
    });
  }

  // === BOOKING FORM VALIDATION ===
  $('#booking-form').on('submit', function (e) {
    const seats = $('#selected-seats-input').val();
    if (!seats) {
      e.preventDefault();
      showToast('Please select at least one seat!', 'danger');
      $('html, body').animate({ scrollTop: $('#seat-map-container').offset().top - 80 }, 600);
      return;
    }
    const name = $('#passenger-name').val().trim();
    const age = parseInt($('#passenger-age').val());
    if (!name || name.length < 2) {
      e.preventDefault();
      showToast('Please enter a valid passenger name', 'danger');
      return;
    }
    if (!age || age < 1 || age > 120) {
      e.preventDefault();
      showToast('Please enter a valid age (1-120)', 'danger');
      return;
    }
  });

  // === TOAST NOTIFICATION ===
  window.showToast = function (message, type = 'info') {
    const icons = { success: 'check-circle', danger: 'exclamation-circle', warning: 'exclamation-triangle', info: 'info-circle' };
    const colors = { success: 'var(--success)', danger: 'var(--danger)', warning: 'var(--warning)', info: 'var(--accent)' };
    const toast = $(`
      <div class="custom-toast" style="
        position: fixed; bottom: 2rem; right: 2rem; z-index: 9999;
        background: var(--bg-card2); border: 1px solid var(--border);
        border-left: 4px solid ${colors[type]}; border-radius: 12px;
        padding: 1rem 1.3rem; min-width: 280px; max-width: 380px;
        display: flex; align-items: center; gap: 10px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.4);
        animation: slideInRight 0.3s ease forwards; color: var(--text-primary);
        font-size: 0.9rem; font-weight: 500;
      ">
        <i class="fas fa-${icons[type]}" style="color: ${colors[type]}; font-size: 1.1rem;"></i>
        <span>${message}</span>
      </div>
    `);
    $('body').append(toast);
    setTimeout(() => {
      toast.css({ opacity: 0, transform: 'translateX(20px)', transition: 'all 0.3s' });
      setTimeout(() => toast.remove(), 300);
    }, 3500);
  };

  // === CONFIRM CANCEL BOOKING ===
  $(document).on('click', '.cancel-booking-btn', function (e) {
    e.preventDefault();
    const bookingRef = $(this).data('ref');
    const url = $(this).attr('href');
    showConfirmModal(
      'Cancel Booking',
      `Are you sure you want to cancel booking <strong>${bookingRef}</strong>? This action cannot be undone.`,
      () => { window.location.href = url; }
    );
  });

  // === CONFIRM MODAL ===
  window.showConfirmModal = function (title, message, onConfirm) {
    const modal = $(`
      <div style="
        position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 99999;
        display: flex; align-items: center; justify-content: center;
        animation: fadeIn 0.2s ease;
      ">
        <div style="
          background: var(--bg-card); border: 1px solid var(--border);
          border-radius: 16px; padding: 2rem; max-width: 420px; width: 90%;
          box-shadow: 0 20px 60px rgba(0,0,0,0.5);
          animation: fadeInUp 0.3s ease;
        ">
          <h4 style="font-family: var(--font-heading); margin-bottom: 0.8rem;">${title}</h4>
          <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">${message}</p>
          <div style="display: flex; gap: 0.8rem; justify-content: flex-end;">
            <button id="modal-cancel" style="
              background: var(--bg-card2); border: 1px solid var(--border);
              color: var(--text-secondary); padding: 0.6rem 1.4rem;
              border-radius: 8px; cursor: pointer; font-size: 0.9rem;
            ">Keep Booking</button>
            <button id="modal-confirm" style="
              background: linear-gradient(135deg, #EF4444, #DC2626);
              color: #fff; border: none; padding: 0.6rem 1.4rem;
              border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.9rem;
            ">Yes, Cancel</button>
          </div>
        </div>
      </div>
    `);
    $('body').append(modal);
    modal.find('#modal-cancel').on('click', () => modal.remove());
    modal.find('#modal-confirm').on('click', () => { modal.remove(); onConfirm(); });
    modal.on('click', function (e) { if ($(e.target).is(modal)) modal.remove(); });
  };

  // === PRINT TICKET ===
  window.printTicket = function () {
    window.print();
  };

  // === ADMIN: CONFIRM DELETE ===
  $(document).on('click', '.delete-btn', function (e) {
    e.preventDefault();
    const url = $(this).attr('href');
    showConfirmModal('Delete Record', 'Are you sure? This action is permanent.', () => {
      window.location.href = url;
    });
  });

  // === NAVBAR SCROLL EFFECT ===
  $(window).on('scroll', function () {
    if ($(window).scrollTop() > 50) {
      $('.navbar').css('padding', '0.5rem 0');
    } else {
      $('.navbar').css('padding', '0.8rem 0');
    }
  });

  // === NUMBER COUNTER ANIMATION ===
  function animateCounter($el) {
    const target = parseInt($el.text().replace(/\D/g, ''));
    $({ count: 0 }).animate({ count: target }, {
      duration: 1500,
      easing: 'swing',
      step: function () {
        $el.text(Math.ceil(this.count));
      },
      complete: function () {
        $el.text(target);
      }
    });
  }

  // Trigger counter on hero stats
  $('.hero-stat h3').each(function () {
    animateCounter($(this));
  });

});

// === PAGE LOADER ===
window.addEventListener('load', function () {
  const loader = document.getElementById('page-loader');
  if (loader) {
    loader.style.opacity = '0';
    setTimeout(() => loader.remove(), 400);
  }
});