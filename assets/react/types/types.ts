export interface TemporaryEmailBox {
  email: string;
  uuid: string;
}

export interface ReceivedEmailResponseListDto {
  uuid: string;
  from: string;
  real_to: string;
  from_name: string | null;
  subject: string;
  verification_code: string | null;
  received_at: Date;
}

export interface ReceivedEmailResponseDto {
  uuid: string;
  from: string;
  real_to: string;
  from_name: string | null;
  subject: string;
  html: string | null;
  verification_code: string | null;
  received_at: Date;
}

export interface ValidateEmailBoxResponseDto {
  is_valid: boolean;
}

export interface ErrorResponseDto {
  code: number;
  error: string;
}

export interface Domain {
  domain: string;
  premium: boolean;
}

export interface AccountInfo {
  loggedIn: boolean;
  name: string;
  avatarUrl: string | null;
  quotaUsed: number;
  quotaLimit: number;
  linuxdoEnabled: boolean;
}

export interface AccountEmailBox {
  email: string;
  uuid: string;
  created_at: string;
  deleted: boolean;
}

export interface AccountEmailBoxesResponse {
  quota: { used: number; limit: number };
  boxes: AccountEmailBox[];
}
