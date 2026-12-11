document.addEventListener('DOMContentLoaded', () => {
    const loader = document.getElementById('ajaxLoader');
    const messageBox = document.getElementById('ajaxMessage');

    function setLoading(isLoading) {
        if (!loader) return;
        loader.classList.toggle('is-active', Boolean(isLoading));
    }

    function showMessage(msg, type = 'info') {
        if (!messageBox) return;
        messageBox.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
    }

    function renderBadge(badgeEl, bookedCount, maxCapacity) {
        if (!badgeEl) return;
        const booked = Number(bookedCount) || 0;
        const cap = Number(maxCapacity) || 0;
        const left = Math.max(0, cap - booked);

        badgeEl.classList.remove('bg-secondary', 'bg-success', 'bg-warning', 'bg-danger', 'text-dark');

        if (cap > 0 && booked >= cap) {
            badgeEl.classList.add('bg-danger');
            badgeEl.textContent = 'Full';
        } else if (left > 0 && left <= 3) {
            badgeEl.classList.add('bg-warning', 'text-dark');
            badgeEl.textContent = `${left} ${left === 1 ? 'spot' : 'spots'} left`;
        } else {
            badgeEl.classList.add('bg-success');
            badgeEl.textContent = `${left} ${left === 1 ? 'spot' : 'spots'} open`;
        }
    }

    // পেজ লোড হলে সব ব্যাজ ইনিশিয়ালাইজ করবে
    document.querySelectorAll('[data-badge-for]').forEach((badge) => {
        renderBadge(badge, badge.dataset.booked, badge.dataset.capacity);
    });
    setLoading(false);

    // Book / Cancel বাটনের Ajax হ্যান্ডলার
    document.querySelectorAll('.js-booking-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const slotId = btn.dataset.slotId;
            const action = btn.dataset.action;
            if (!slotId || !action) return;

            btn.disabled = true;
            setLoading(true);

            try {
                const formData = new URLSearchParams();
                formData.append('slot_id', slotId);
                formData.append('action', action);

                const response = await fetch('api/toggle_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData.toString(),
                });

                const data = await response.json();
                if (!response.ok || !data.ok) {
                    showMessage(data.message || 'Could not update booking.', 'danger');
                    btn.disabled = false;
                    return;
                }

                const countEl = document.querySelector(`[data-count-for="${slotId}"]`);
                const badgeEl = document.querySelector(`[data-badge-for="${slotId}"]`);

                if (countEl) {
                    countEl.textContent = `${data.booked_count} / ${data.max_capacity}`;
                }
                if (badgeEl) {
                    renderBadge(badgeEl, data.booked_count, data.max_capacity);
                }

                if (action === 'book') {
                    btn.dataset.action = 'cancel';
                    btn.className = 'btn btn-sm btn-outline-danger js-booking-btn';
                    btn.textContent = 'Cancel Booking';
                } else {
                    btn.dataset.action = 'book';
                    btn.className = 'btn btn-sm btn-info text-dark fw-semibold js-booking-btn';
                    btn.textContent = 'Book Slot';
                }

                showMessage(data.message || 'Updated successfully.', 'success');
            } catch (err) {
                showMessage('Network error while updating slot.', 'danger');
            } finally {
                btn.disabled = false;
                setLoading(false);
            }
        });
    });
});