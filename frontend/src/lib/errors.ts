import { ApiError } from './http';

/** Коды из ApiExceptionListener сервисов auth, catalog, scheduling и sales. */
const MESSAGES: Record<string, string> = {
  NETWORK_ERROR: 'Нет связи с сервером. Проверьте подключение и попробуйте ещё раз.',
  UNAUTHORIZED: 'Нужно войти. Если вы уже входили, срок входа истёк: войдите снова.',
  FORBIDDEN: 'Это действие недоступно для вашей роли.',
  INVALID_CREDENTIALS: 'Неверный логин или пароль.',
  LOGIN_ALREADY_TAKEN: 'Такой логин уже занят. Выберите другой.',
  SEAT_ALREADY_TAKEN: 'Одно из выбранных мест уже занято. Выберите другие места.',
  SEAT_NOT_FOUND: 'Такого места нет в этом зале.',
  SESSION_NOT_FOUND: 'Сеанс не найден.',
  SESSION_ALREADY_STARTED: 'Сеанс уже начался, это действие недоступно.',
  SESSION_HAS_BOOKINGS: 'На сеанс есть брони или билеты, изменить или отменить его нельзя.',
  SCHEDULING_UNAVAILABLE: 'Расписание сейчас недоступно. Попробуйте позже.',
  BOOKING_NOT_FOUND: 'Бронь не найдена.',
  BOOKING_EXPIRED: 'Время брони истекло, места освобождены. Выберите места заново.',
  BOOKING_CANCELLED: 'Бронь отменена.',
  BOOKING_ALREADY_PAID: 'Бронь уже оплачена, отменить её нельзя.',
  FILM_NOT_FOUND: 'Фильм не найден.',
  GENRE_NOT_FOUND: 'Жанр не найден.',
  PERSON_NOT_FOUND: 'Человек не найден.',
  GENRE_ALREADY_EXISTS: 'Жанр с таким названием уже есть.',
  GENRE_IN_USE: 'Жанр указан в фильмах, удалить его нельзя.',
  PERSON_IN_USE: 'Человек указан в фильмах, удалить его нельзя.',
  MALFORMED_REQUEST: 'Сервер не смог прочитать запрос.',
  SESSION_ALREADY_OVERLAPS: 'В этом зале в это время уже идёт другой сеанс.',
  INVALID_SESSION: 'Сеанс нельзя назначить: начало в прошлом, цена не больше нуля или фильм снят с проката.',
  SALES_UNAVAILABLE: 'Не удалось проверить брони на сеанс. Попробуйте позже.',
  CATALOG_UNAVAILABLE: 'Каталог фильмов сейчас недоступен. Попробуйте позже.',
  HALL_NOT_FOUND: 'Зал не найден.',
};

export const messageForCode = (code: string): string => MESSAGES[code] ?? code;

/** Текст ошибки для пользователя. Для ошибок проверки показываем сообщение сервера. */
export function errorText(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.code === 'VALIDATION_FAILED') return `Данные не прошли проверку: ${error.message}`;
    return MESSAGES[error.code] ?? `Не удалось выполнить действие (${error.code}).`;
  }
  return 'Что-то пошло не так. Попробуйте ещё раз.';
}

export function isErrorCode(error: unknown, code: string): boolean {
  return error instanceof ApiError && error.code === code;
}
