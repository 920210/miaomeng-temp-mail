import {useSyncExternalStore} from "react";
import axios from "axios";
import {ErrorResponseDto, TemporaryEmailBox, ValidateEmailBoxResponseDto} from "../types/types";

interface State {
  temporaryEmailBox: TemporaryEmailBox | null;
  fatalError: ErrorResponseDto | null;
}

let state: State = {temporaryEmailBox: null, fatalError: null};
const listeners = new Set<() => void>();

const setState = (patch: Partial<State>) => {
  state = {...state, ...patch};
  listeners.forEach(listener => listener());
};

const subscribe = (listener: () => void) => {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
};

export const useTemporaryEmailBoxStore = () => useSyncExternalStore(subscribe, () => state);

export const setEmailBox = (box: TemporaryEmailBox) => {
  localStorage.setItem('email', box.email);
  localStorage.setItem('email-uuid', box.uuid);
  setState({temporaryEmailBox: box, fatalError: null});
};

export const regenerateEmailBox = (domain: string | null = null, prefix: string | null = null) => {
  const payload: {domain?: string; prefix?: string} = {};
  if (domain !== null) {
    payload.domain = domain;
  }
  if (prefix !== null && prefix.trim() !== '') {
    payload.prefix = prefix.trim().toLowerCase();
  }

  return axios.post('/api/email-box', Object.keys(payload).length > 0 ? payload : undefined)
    .then(r => {
      const generatedEmailBox = r.data as TemporaryEmailBox;
      setEmailBox(generatedEmailBox);
      return null;
    })
    .catch(e => {
      const data = e.response?.data;
      const error = data && typeof data === 'object' && 'error' in data
        ? data as ErrorResponseDto
        : {code: 0, error: '生成邮箱失败，请稍后重试。'};
      setState({fatalError: error});
      return error.error;
    });
};

/**
 * Restore an inbox by its address only (no password). Private inboxes require the owner to be signed in.
 * Returns an error message on failure, or null on success.
 */
export const restoreEmailBoxByAddress = (email: string) => {
  return axios.post('/api/email-box/restore', {email: email.trim()})
    .then(r => {
      const box = r.data as TemporaryEmailBox;
      setEmailBox(box);
      return null;
    })
    .catch(e => {
      const data = e.response?.data;
      if (data && typeof data === 'object' && 'error' in data) {
        return (data as ErrorResponseDto).error;
      }
      return '找回失败，请检查邮箱地址是否正确。';
    });
};

export const restoreEmailBox = () => {
  const params = new URLSearchParams(window.location.search);
  const impersonateEmail = params.get('impersonate_email');
  const impersonateUuid = params.get('impersonate_uuid');

  if (impersonateEmail && impersonateUuid) {
    localStorage.setItem('email', impersonateEmail);
    localStorage.setItem('email-uuid', impersonateUuid);
    window.history.replaceState({}, '', '/');
    setState({temporaryEmailBox: {email: impersonateEmail, uuid: impersonateUuid}});
    return;
  }

  const savedEmail = localStorage.getItem('email');
  const savedUuid = localStorage.getItem('email-uuid');

  if (savedEmail === null || savedUuid === null) {
    regenerateEmailBox();
    return;
  }

  axios.post('/api/email-box/validate', {email: savedEmail, uuid: savedUuid})
    .then(r => {
      const validationResponse = r.data as ValidateEmailBoxResponseDto;

      if (validationResponse.is_valid) {
        setState({temporaryEmailBox: {email: savedEmail, uuid: savedUuid}});
      } else {
        regenerateEmailBox();
      }
    })
    .catch(() => {
      regenerateEmailBox();
    });
};
