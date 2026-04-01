const Exporter = (() => {
  function toCSV(entries, label) {
    const headers = ['Day', 'Period', 'Course', 'Instructor', 'Room', 'Section'];
    const rows = entries.map(e => [e.day, e.period, e.course_name, e.instructor_name, e.room_name, e.section_name]);
    const csv = [headers, ...rows].map(r => r.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = `timetable-${label}.csv`; a.click();
  }

  async function toPDF(entries, label) {
    if (!window.jspdf) {
        const s1 = document.createElement('script'); s1.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
        const s2 = document.createElement('script'); s2.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js';
        document.head.append(s1, s2);
        await new Promise(r => s2.onload = r);
    }
    const doc = new window.jspdf.jsPDF();
    doc.text(`Timetable: ${label}`, 10, 10);
    doc.autoTable({
      head: [['Day', 'P', 'Course', 'Instructor', 'Room']],
      body: entries.map(e => [e.day, e.period, e.course_code, e.instructor_name, e.room_name])
    });
    doc.save(`timetable-${label}.pdf`);
  }

  return { toCSV, toPDF };
})();
