import React, {useCallback, useEffect, useState} from "react";
import axios from "axios";
import {AccountEmailBox, AccountEmailBoxesResponse} from "../../types/types";
import {regenerateEmailBox, setEmailBox} from "../../store/temporaryEmailBoxStore";

interface Props {
  activeUuid: string | null;
  quotaLimit: number;
}

const MyInboxes = ({activeUuid, quotaLimit}: Props) => {
  const [data, setData] = useState<AccountEmailBoxesResponse | null>(null);
  const [busyUuid, setBusyUuid] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [copiedUuid, setCopiedUuid] = useState<string | null>(null);

  const load = useCallback(() => {
    axios.get('/api/account/email-boxes')
      .then(r => setData(r.data as AccountEmailBoxesResponse))
      .catch(() => setError('加载私人邮箱列表失败，请刷新页面重试。'));
  }, []);

  useEffect(() => {
    load();
  }, [activeUuid, load]);

  const handleUse = (box: AccountEmailBox) => {
    setEmailBox({email: box.email, uuid: box.uuid});
    window.scrollTo({top: 0, behavior: 'smooth'});
  };

  const handleCopy = (box: AccountEmailBox) => {
    navigator.clipboard?.writeText(box.email).catch(() => undefined);
    setCopiedUuid(box.uuid);
    window.setTimeout(() => setCopiedUuid(null), 1500);
  };

  const handleDelete = (box: AccountEmailBox) => {
    if (!window.confirm(`确定删除「${box.email}」吗？\n删除后邮件不可访问，且已占用的额度不会返还。`)) {
      return;
    }
    setBusyUuid(box.uuid);
    setError(null);
    axios.delete('/api/email-box/' + box.uuid)
      .then(() => {
        if (activeUuid === box.uuid) {
          const fallback = boxes.find(b => !b.deleted && b.uuid !== box.uuid);
          if (fallback) {
            setEmailBox({email: fallback.email, uuid: fallback.uuid});
          } else {
            regenerateEmailBox();
          }
        }
        load();
      })
      .catch(e => setError(e.response?.data?.error ?? '删除失败，请稍后重试。'))
      .finally(() => setBusyUuid(null));
  };

  const handleRevive = (box: AccountEmailBox) => {
    setBusyUuid(box.uuid);
    setError(null);
    axios.post('/api/email-box/' + box.uuid + '/revive')
      .then(() => load())
      .catch(e => setError(e.response?.data?.error ?? '复活失败，请稍后重试。'))
      .finally(() => setBusyUuid(null));
  };

  const used = data?.quota.used ?? 0;
  const limit = data?.quota.limit ?? quotaLimit;
  const boxes = data?.boxes ?? [];

  return (
    <div className="mm-my-inboxes">
      <div className="mm-my-header">
        <div className="mm-my-title"><i className="fas fa-box-archive"/> 我的私人邮箱</div>
        <div className="mm-quota-pill">
          额度 <strong className="gold-text">{used}/{limit}</strong>
          <span className="mm-muted mm-small">（剩余 {Math.max(0, limit - used)} 个）</span>
        </div>
      </div>

      {error && <div className="mm-alert mm-alert-error mm-alert-small">{error}</div>}

      {data === null && <p className="mm-muted mm-small">加载中…</p>}
      {data !== null && boxes.length === 0 && (
        <p className="mm-muted mm-small">还没有私人邮箱，点击上方「生成新私人邮箱」创建一个吧。</p>
      )}

      {boxes.length > 0 && (
        <div className="mm-my-list">
          {boxes.map(box => (
            <div
              key={box.uuid}
              className={'mm-my-row' + (box.deleted ? ' is-deleted' : '') + (activeUuid === box.uuid && !box.deleted ? ' is-active' : '')}
            >
              <div className="mm-my-email">
                <span className="mm-my-dot"/>
                <span>{box.email}</span>
                {box.deleted && <span className="mm-tag-deleted">已删除</span>}
                {activeUuid === box.uuid && !box.deleted && <span className="mm-tag-current">当前</span>}
              </div>
              <div className="mm-my-actions">
                {!box.deleted && (
                  <>
                    <button className="mm-mini-btn" onClick={() => handleCopy(box)} type="button">
                      <i className={copiedUuid === box.uuid ? "fas fa-check" : "fas fa-copy"}/> {copiedUuid === box.uuid ? '已复制' : '复制'}
                    </button>
                    <button className="mm-mini-btn" onClick={() => handleUse(box)} disabled={activeUuid === box.uuid} type="button">
                      <i className="fas fa-inbox"/> 打开
                    </button>
                    <button className="mm-mini-btn mm-mini-danger" onClick={() => handleDelete(box)} disabled={busyUuid === box.uuid} type="button">
                      <i className="fas fa-trash"/> 删除
                    </button>
                  </>
                )}
                {box.deleted && (
                  <button className="mm-mini-btn mm-mini-gold" onClick={() => handleRevive(box)} disabled={busyUuid === box.uuid} type="button">
                    <i className="fas fa-rotate-left"/> 复活
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
      <p className="mm-hint">删除后显示为「已删除」，占用额度不返还；误删可以随时点「复活」恢复它。</p>
    </div>
  );
};

export default MyInboxes;
