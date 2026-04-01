const API = (() => {
  const BASE = window.location.origin + '/timetable-gen/api';

  async function request(method, path, body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(BASE + path, opts);
    const data = await res.json();
    if (!res.ok) throw { status: res.status, ...data };
    return data;
  }

  return {
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body),
    put: (path, body) => request('PUT', path, body),
    patch: (path, body) => request('PATCH', path, body),
    delete: (path) => request('DELETE', path),

    courses: {
      getAll: () => request('GET', '/courses'),
      create: (d) => request('POST', '/courses', d),
      update: (id, d) => request('PUT', `/courses/${id}`, d),
      delete: (id) => request('DELETE', `/courses/${id}`),
    },
    instructors: {
      getAll: () => request('GET', '/instructors'),
      create: (d) => request('POST', '/instructors', d),
      update: (id, d) => request('PUT', `/instructors/${id}`, d),
      delete: (id) => request('DELETE', `/instructors/${id}`),
      getAvailability: (id) => request('GET', `/instructors/${id}/availability`),
      saveAvailability: (id, slots) => request('POST', `/instructors/${id}/availability`, { slots }),
    },
    rooms: {
      getAll: () => request('GET', '/rooms'),
      create: (d) => request('POST', '/rooms', d),
      update: (id, d) => request('PUT', `/rooms/${id}`, d),
      delete: (id) => request('DELETE', `/rooms/${id}`),
    },
    sections: {
      getAll: () => request('GET', '/sections'),
      create: (d) => request('POST', '/sections', d),
      update: (id, d) => request('PUT', `/sections/${id}`, d),
      delete: (id) => request('DELETE', `/sections/${id}`),
    },
    timeslots: { getAll: () => request('GET', '/timeslots') },
    offerings: {
      getAll: (p = '') => request('GET', `/offerings${p}`),
      create: (d) => request('POST', '/offerings', d),
      delete: (id) => request('DELETE', `/offerings/${id}`),
    },
    generate: {
      prepare: (d) => request('POST', '/generate', d),
      save: (d) => request('POST', '/generate/save', d),
    },
    snapshots: {
      getAll: () => request('GET', '/snapshots'),
      getOne: (id) => request('GET', `/snapshots/${id}`),
      delete: (id) => request('DELETE', `/snapshots/${id}`),
      activate: (id) => request('POST', `/snapshots/${id}/activate`),
    },
    timetable: {
      updateEntry: (id, d) => request('PATCH', `/timetable/entries/${id}`, d),
    },
    auth: {
      login: (d) => request('POST', '/auth/login', d),
      logout: () => request('POST', '/auth/logout'),
      check: () => request('GET', '/auth/check'),
    },
    departments: {
      getAll: () => request('GET', '/departments'),
    }
  };
})();
