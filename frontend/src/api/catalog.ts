import { config } from '../config';
import { request } from '../lib/http';
import type { Film, FilmFilter, FilmInput, FilmStatus, Genre, Person } from './types';

const call = <T>(path: string, options?: Parameters<typeof request>[2]) =>
  request<T>(config.catalogUrl, path, options);

export const catalogApi = {
  listFilms: (filter: FilmFilter = {}, signal?: AbortSignal) =>
    call<{ items: Film[] }>('/api/v1/films', { query: { ...filter }, signal }).then((r) => r.items),
  getFilm: (id: string, signal?: AbortSignal) => call<Film>(`/api/v1/films/${id}`, { signal }),
  createFilm: (input: FilmInput) => call<Film>('/api/v1/films', { method: 'POST', body: input }),
  updateFilm: (id: string, input: FilmInput) => call<Film>(`/api/v1/films/${id}`, { method: 'PUT', body: input }),
  changeFilmStatus: (id: string, status: FilmStatus) =>
    call<Film>(`/api/v1/films/${id}/status`, { method: 'PUT', body: { status } }),

  listGenres: (signal?: AbortSignal) =>
    call<{ items: Genre[] }>('/api/v1/genres', { signal }).then((r) => r.items),
  createGenre: (name: string) => call<Genre>('/api/v1/genres', { method: 'POST', body: { name } }),
  renameGenre: (id: string, name: string) => call<Genre>(`/api/v1/genres/${id}`, { method: 'PUT', body: { name } }),
  deleteGenre: (id: string) => call<void>(`/api/v1/genres/${id}`, { method: 'DELETE' }),

  listPeople: (signal?: AbortSignal) =>
    call<{ items: Person[] }>('/api/v1/people', { signal }).then((r) => r.items),
  createPerson: (name: string) => call<Person>('/api/v1/people', { method: 'POST', body: { name } }),
  updatePerson: (id: string, name: string) => call<Person>(`/api/v1/people/${id}`, { method: 'PUT', body: { name } }),
  deletePerson: (id: string) => call<void>(`/api/v1/people/${id}`, { method: 'DELETE' }),
};
