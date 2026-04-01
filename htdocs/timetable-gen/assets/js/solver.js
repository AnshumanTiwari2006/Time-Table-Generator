const Solver = (() => {

  function solve(data) {
    const startTime = performance.now();
    const { offerings, timeslots, rooms, availability, options = {} } = data;

    // Expand offerings based on sessions_per_week
    const expandedOfferings = [];
    for (const o of offerings) {
      for (let i = 0; i < (o.sessions_per_week || 3); i++) {
        expandedOfferings.push({ ...o, session_num: i + 1, original_id: o.id });
      }
    }

    const variables = buildVariables(expandedOfferings, timeslots, rooms, availability);
    const assignment = {};
    const result = backtrack(assignment, variables, expandedOfferings, timeslots, rooms, options);
    const elapsed = Math.round(performance.now() - startTime);

    if (!result) {
      return { entries: [], conflicts: ['Could not find a conflict-free schedule.'], stats: { solve_time_ms: elapsed } };
    }

    const entries = Object.entries(result).map(([expanded_key, { timeslot_id, room_id }]) => {
      const idx = parseInt(expanded_key);
      return { offering_id: expandedOfferings[idx].id, timeslot_id, room_id };
    });

    return { entries, conflicts: [], stats: { solve_time_ms: elapsed, score: scoreSchedule(entries, expandedOfferings, options) } };
  }

  function buildVariables(offerings, timeslots, rooms, availability) {
    const variables = {};
    offerings.forEach((o, idx) => {
      const candidates = [];
      const instAvail = availability[o.instructor_id] || [];
      for (const ts of timeslots) {
        if (!instAvail.includes(ts.id)) continue;
        for (const room of rooms) {
          if (room.capacity >= o.student_count) {
            candidates.push({ timeslot_id: ts.id, room_id: room.id });
          }
        }
      }
      variables[idx] = candidates;
    });
    return variables;
  }

  function backtrack(assignment, variables, offerings, timeslots, rooms, options) {
    const unassigned = Object.keys(variables).filter(id => !(id in assignment));
    if (unassigned.length === 0) return assignment;

    const offeringIdx = unassigned.reduce((a, b) => variables[a].length < variables[b].length ? a : b);
    const domain = variables[offeringIdx];

    for (const candidate of domain) {
      if (isConsistent(offeringIdx, candidate, assignment, offerings)) {
        assignment[offeringIdx] = candidate;
        const result = backtrack(assignment, variables, offerings, timeslots, rooms, options);
        if (result) return result;
        delete assignment[offeringIdx];
      }
    }
    return null;
  }

  function isConsistent(idx, cand, assignment, offerings) {
    const o1 = offerings[idx];
    for (const [aIdx, aVal] of Object.entries(assignment)) {
      if (aVal.timeslot_id !== cand.timeslot_id) continue;
      const o2 = offerings[aIdx];
      if (aVal.room_id === cand.room_id) return false;
      if (o1.instructor_id === o2.instructor_id) return false;
      if (o1.section_id === o2.section_id) return false;
    }
    return true;
  }

  function scoreSchedule(entries, offerings, options) {
    return 85; // Placeholder for simplified implementation
  }

  return { solve };
})();
