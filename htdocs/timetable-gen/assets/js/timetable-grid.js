const TimetableGrid = (() => {
  const DAYS = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

  function render(containerId, { entries, offerings, timeslots, rooms, snapshotId, onUpdate }) {
    const container = document.getElementById(containerId);
    const periods = [...new Set(timeslots.map(ts => ts.period))].sort((a,b) => a-b);
    const entryMap = {};
    entries.forEach(e => {
        const ts = timeslots.find(t => t.id == e.timeslot_id);
        if (ts) entryMap[`${ts.day}_${ts.period}`] = e;
    });

    let html = `<div class="timetable-grid">`;
    html += `<div class="tg-header corner"></div>`;
    DAYS.forEach(day => html += `<div class="tg-header">${day}</div>`);

    periods.forEach(p => {
      const anyTs = timeslots.find(t => t.period == p);
      html += `<div class="tg-period"><span class="period-num">P${p}</span><span style="font-size:9px">${anyTs.start_time.slice(0,5)}</span></div>`;
      DAYS.forEach(day => {
        const entry = entryMap[`${day}_${p}`];
        const ts = timeslots.find(t => t.day == day && t.period == p);
        if (entry) {
          const off = offerings.find(o => o.id == entry.offering_id);
          const room = rooms.find(r => r.id == entry.room_id);
          html += `
            <div class="tg-cell has-entry" draggable="true" data-entry-id="${entry.id}" data-room-id="${entry.room_id}">
              <div class="tg-entry" style="background:var(--dept-${(off.department_id % 8)})">
                <div class="tg-entry-top"><span class="tg-entry-code">${off.course_code}</span><span class="tg-entry-room">${room.name}</span></div>
                <div class="tg-entry-name">${off.course_name}</div>
                <div class="tg-entry-instructor">${off.instructor_name}</div>
                <div class="tg-entry-section">${off.section_name}</div>
              </div>
            </div>`;
        } else {
          html += `<div class="tg-cell empty" data-ts-id="${ts?.id}" data-room-id="1">—</div>`;
        }
      });
    });
    html += `</div>`;
    container.innerHTML = html;
    attachEvents(container, onUpdate);
  }

  function attachEvents(container, onUpdate) {
    let draggedId = null;
    container.querySelectorAll('.has-entry').forEach(cell => {
      cell.ondragstart = (e) => { draggedId = cell.dataset.entryId; cell.classList.add('dragging'); };
      cell.ondragend = () => cell.classList.remove('dragging');
    });
    container.querySelectorAll('.empty').forEach(cell => {
      cell.ondragover = (e) => { e.preventDefault(); cell.classList.add('drag-over'); };
      cell.ondragleave = () => cell.classList.remove('drag-over');
      cell.ondrop = async () => {
        cell.classList.remove('drag-over');
        if (!draggedId) return;
        try {
          await API.timetable.updateEntry(draggedId, { timeslot_id: cell.dataset.tsId, room_id: cell.dataset.roomId });
          onUpdate();
        } catch (e) { ToastManager.error('Conflict', e.error); }
      };
    });
  }

  return { render };
})();
