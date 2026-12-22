import React, {useEffect, useState} from 'react';
import copy from 'copy-to-clipboard';
import ThereAreNoDomainsError from "../components/errors/domain/ThereAreNoDomainsError";
import {ErrorCode} from "../components/errors/ErrorCode";
import {AccountInfo, Domain} from "../types/types";
import {
  regenerateEmailBox,
  restoreEmailBox,
  restoreEmailBoxByAddress,
  useTemporaryEmailBoxStore,
} from "../store/temporaryEmailBoxStore";
import MyInboxes from "../components/account/myInboxes";

interface Props {
  isPremium: boolean;
  domains: Domain[];
  account: AccountInfo;
}

const EmailGenerator = ({isPremium, domains, account}: Props) => {
  const {temporaryEmailBox, fatalError} = useTemporaryEmailBoxStore();
  const [copied, setCopied] = useState(false);
  const [selectedDomain, setSelectedDomain] = useState<string>('');
  const [prefix, setPrefix] = useState('');
  const [busy, setBusy] = useState(false);
  const [restoreInput, setRestoreInput] = useState('');
  const [restoreError, setRestoreError] = useState<string | null>(null);
  const [restoring, setRestoring] = useState(false);

  useEffect(() => {
    if (temporaryEmailBox === null) {
      restoreEmailBox();
    }
  }, []);

  const canChooseDomain = account.loggedIn && domains.length > 0;

  const handleCopy = () => {
    if (temporaryEmailBox === null) {
      return;
    }
    copy(temporaryEmailBox.email);
    setCopied(true);
    window.setTimeout(() => setCopied(false), 1500);
  };

  const handleGenerate = () => {
    if (busy) {
      return;
    }
    setBusy(true);
    setCopied(false);
    regenerateEmailBox(
      canChooseDomain && selectedDomain !== '' ? selectedDomain : null,
      account.loggedIn ? prefix : null,
    ).finally(() => setBusy(false));
  };

  const handleRestore = () => {
    if (restoring) {
      return;
    }
    if (restoreInput.trim() === '') {
      setRestoreError('请输入邮箱地址。');
      return;
    }
    setRestoring(true);
    setRestoreError(null);
    restoreEmailBoxByAddress(restoreInput)
      .then(err => {
        if (err) {
          setRestoreError(err);
        } else {
          setRestoreInput('');
        }
      })
      .finally(() => setRestoring(false));
  };

  if (fatalError !== null && fatalError.code === ErrorCode.THERE_ARE_NO_DOMAINS) {
    return <ThereAreNoDomainsError/>;
  }

  return (
    <div className="mm-generator">
      {account.loggedIn ? (
        <div className="mm-account-bar">
          <div className="mm-account-user">
            {account.avatarUrl ? (
              <img className="mm-avatar" src={account.avatarUrl} alt="" referrerPolicy="no-referrer"/>
            ) : (
              <span className="mm-avatar mm-avatar-placeholder"><i className="fas fa-user"/></span>
            )}
            <span>
              <span className="mm-muted">已登录：</span>
              <strong className="gold-text">{account.name}</strong>
            </span>
          </div>
          <div className="mm-account-actions">
            <a className="button is-small mm-btn-ghost" href="/logout">退出登录</a>
          </div>
        </div>
      ) : (
        <div className="mm-login-bar">
          <span className="mm-muted">
            登录后可拥有 <strong className="gold-text">{account.quotaLimit}</strong> 个私人邮箱，支持自定义前缀、仅自己可见、地址永久保留
          </span>
          {account.linuxdoEnabled ? (
            <a className="button is-primary is-small" href="/connect/linuxdo">
              <span className="icon"><i className="fas fa-right-to-bracket"></i></span>
              <span>使用 LINUX DO 登录</span>
            </a>
          ) : (
            <span className="mm-muted mm-small">（管理员尚未配置 LINUX DO Connect）</span>
          )}
        </div>
      )}

      <div className="mm-address-row">
        <label className="mm-address-label">你的临时邮箱地址</label>
        <div className="mm-address-input-row">
          <input
            className="input mm-address-input"
            type="text"
            value={temporaryEmailBox === null ? '正在生成…' : temporaryEmailBox.email}
            aria-label="你的临时邮箱地址"
            readOnly
          />
          <button className="button is-primary mm-copy-btn" onClick={handleCopy} type="button">
            <span className="icon"><i className={copied ? "fas fa-check" : "fas fa-copy"}></i></span>
            <span>{copied ? '已复制' : '复制'}</span>
          </button>
        </div>
      </div>

      {fatalError !== null && (
        <div className="mm-alert mm-alert-error">{fatalError.error}</div>
      )}

      <div className="mm-actions">
        {account.loggedIn && (
          <div className="mm-field mm-field-grow">
            <label className="mm-field-label">自定义前缀（可选）</label>
            <div className="mm-prefix-row">
              <input
                className="input"
                type="text"
                value={prefix}
                onChange={e => setPrefix(e.target.value.toLowerCase().replace(/[^a-z0-9._-]/g, ''))}
                placeholder="例如：miao"
                maxLength={30}
                aria-label="自定义邮箱前缀"
              />
              <span className="mm-prefix-at">@</span>
              {canChooseDomain && domains.length > 1 ? (
                <select
                  className="input mm-domain-select"
                  value={selectedDomain}
                  onChange={e => setSelectedDomain(e.target.value)}
                  aria-label="选择域名"
                >
                  <option value="">随机域名</option>
                  {domains.map(domain => (
                    <option key={domain.domain} value={domain.domain}>
                      {domain.domain}{domain.premium ? '（高级）' : ''}
                    </option>
                  ))}
                </select>
              ) : (
                <span className="mm-domain-static">{temporaryEmailBox?.email.split('@')[1] ?? '…'}</span>
              )}
            </div>
          </div>
        )}

        <div className="mm-action-button">
          <button className="button is-primary" onClick={handleGenerate} disabled={busy} type="button">
            <span className="icon"><i className="fas fa-sync-alt"/></span>
            <span>{busy ? '生成中…' : account.loggedIn ? '生成新私人邮箱' : '换一个地址'}</span>
          </button>
        </div>
      </div>
      {account.loggedIn && (
        <p className="mm-hint">每生成一个新地址会占用 1 个私人邮箱额度（{account.quotaLimit} 个），删除后额度不返还。</p>
      )}

      <div className="mm-restore">
        <div className="mm-restore-title"><i className="fas fa-inbox"/> 已有邮箱？免注册找回</div>
        <div className="mm-restore-row">
          <input
            className="input"
            type="email"
            value={restoreInput}
            onChange={e => setRestoreInput(e.target.value)}
            onKeyDown={e => { if (e.key === 'Enter') handleRestore(); }}
            placeholder="输入你的完整邮箱地址"
            aria-label="输入要找回的邮箱地址"
          />
          <button className="button is-primary is-outlined mm-restore-btn" onClick={handleRestore} disabled={restoring} type="button">
            <span className="icon"><i className="fas fa-key"/></span>
            <span>{restoring ? '找回中…' : '找回邮箱'}</span>
          </button>
        </div>
        {restoreError && <div className="mm-alert mm-alert-error mm-alert-small">{restoreError}</div>}
        <p className="mm-hint">
          公开地址凭地址即可找回（无密码，知道地址的人都能看到收件箱）；登录用户的私人邮箱需先登录同一账号。
        </p>
      </div>

      {account.loggedIn && <MyInboxes activeUuid={temporaryEmailBox?.uuid ?? null} quotaLimit={account.quotaLimit}/>}
    </div>
  );
}

export default EmailGenerator;
