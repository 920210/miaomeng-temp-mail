import React, {useEffect, useState} from "react";
import {ReceivedEmailResponseDto, ReceivedEmailResponseListDto, TemporaryEmailBox} from "../../types/types";
import axios from "axios";
import {useInterval} from "react-use";
import {Centrifuge} from "centrifuge";

interface Props {
  temporaryEmailBox: TemporaryEmailBox | null;
}

const SAFE_LINK_PROTOCOLS = ["http:", "https:", "mailto:"];

// The email is rendered in a sandboxed iframe, so a link can't navigate the frame itself
// (and most sites refuse to be framed anyway). Force every link to open in a new tab instead.
const openLinksInNewTab = (doc: Document) => {
  const base = doc.createElement("base");
  base.target = "_blank";
  doc.head.prepend(base);

  doc.querySelectorAll<HTMLAnchorElement | HTMLAreaElement>("a[href], area[href]").forEach(link => {
    if (!SAFE_LINK_PROTOCOLS.includes(link.protocol)) {
      link.removeAttribute("href");
      return;
    }

    link.target = "_blank";
    link.rel = "noopener noreferrer";
  });
};

const copyText = (text: string) => {
  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text);
  }
  const el = document.createElement("textarea");
  el.value = text;
  el.style.position = "fixed";
  el.style.opacity = "0";
  document.body.appendChild(el);
  el.select();
  document.execCommand("copy");
  document.body.removeChild(el);
  return Promise.resolve();
};

const Inbox = ({temporaryEmailBox}: Props) => {
  const [receivedEmails, setReceivedEmails] = useState<ReceivedEmailResponseListDto[]>([]);
  const [selectedEmail, setSelectedEmail] = useState<ReceivedEmailResponseDto | null>(null);
  const [copiedCode, setCopiedCode] = useState<string | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);

  const fetchEmails = () => {
    if (temporaryEmailBox === null) {
      return;
    }

    axios.get('/api/email-box/' + temporaryEmailBox.uuid + '/emails')
      .then(r => {
        const emails = r.data as ReceivedEmailResponseListDto[];
        setReceivedEmails(emails);
        setLoadError(null);
      })
      .catch(e => {
        const msg = e.response?.data?.error;
        setReceivedEmails([]);
        setLoadError(typeof msg === 'string' ? msg : '收件箱加载失败，请确认你有权访问该邮箱。');
      });
  }

  const handleSelectEmail = (email: ReceivedEmailResponseListDto) => {
    axios.get('/api/email-box/' + temporaryEmailBox.uuid + '/email/' + email.uuid)
      .then(r => {
        setSelectedEmail(r.data)
      })
      .catch(() => undefined);
  }

  const handleViewFullScreen = (email: ReceivedEmailResponseDto) => {
    window.open('/email-box/' + temporaryEmailBox.uuid + '/email/' + email.uuid, "_blank");
  }

  const handleCopyCode = (code: string, event?: React.MouseEvent) => {
    if (event) {
      event.stopPropagation();
    }
    copyText(code).then(() => {
      setCopiedCode(code);
      window.setTimeout(() => setCopiedCode(null), 1500);
    }).catch(() => undefined);
  }

  // Fetch emails every 5 seconds
  useInterval(fetchEmails, 5000);

  useEffect(() => {
    setSelectedEmail(null);
    setLoadError(null);
    fetchEmails();
  }, [temporaryEmailBox])

  useEffect(() => {
    if (temporaryEmailBox === null) {
      return;
    }

    const protocol = window.location.protocol === "https:" ? "wss" : "ws";
    const centrifuge = new Centrifuge(protocol + "://" + window.location.host + "/connection/websocket");
    const subscription = centrifuge.newSubscription('email-box:' + temporaryEmailBox.uuid);

    subscription.on('publication', fetchEmails);
    subscription.subscribe();
    centrifuge.connect();

    return () => {
      centrifuge.disconnect();
    };
  }, [temporaryEmailBox]);

  return (
    <section className="section mm-inbox-section">
      <div className="container">
        <div className="columns is-centered">
          <div className="column is-8">
            <div className="box p-0 mm-inbox-box">
              <div className="columns is-mobile m-0 mm-inbox-head py-3 px-4">
                <div className="column">
                  <p className="mm-inbox-col-title">发件人 / 验证码</p>
                </div>

                <div className="column is-hidden-mobile">
                  <p className="mm-inbox-col-title">主题</p>
                </div>

                <div className="column is-narrow has-text-right">
                  <p className="mm-inbox-col-title">查看</p>
                </div>
              </div>

              {loadError !== null && (
                <div className="has-text-centered p-6">
                  <p className="is-size-6 mm-text-danger">{loadError}</p>
                </div>
              )}

              {loadError === null && selectedEmail === null && receivedEmails.length === 0 && (
                <div className="has-text-centered p-6">
                  <span className="icon is-large">
                    <i className="fas fa-cat fa-3x mm-empty-cat"/>
                  </span>
                  <p className="title is-5 mt-4 mm-empty-title">收件箱空空的喵～</p>
                  <p className="subtitle is-6 mm-muted">
                    新邮件到达后会自动出现，无需手动刷新。
                  </p>
                </div>
              )}

              {loadError === null && selectedEmail === null && receivedEmails.map(email => {
                return (
                  <div
                    key={email.uuid}
                    className="columns is-mobile m-0 py-3 px-4 is-vcentered is-clickable mm-inbox-row"
                    onClick={() => handleSelectEmail(email)}
                  >
                    <div className="column">
                      <p className="has-text-weight-semibold mm-from-name">{email.from_name || email.from}</p>
                      {email.from_name && <p className="is-size-7 mm-muted">{email.from}</p>}

                      {email.verification_code && (
                        <span
                          className="mm-code-chip"
                          onClick={(e) => handleCopyCode(email.verification_code as string, e)}
                          title="点击复制验证码"
                        >
                          验证码 <strong>{email.verification_code}</strong>
                          <i className={copiedCode === email.verification_code ? "fas fa-check" : "fas fa-copy"}/>
                        </span>
                      )}

                      <p className="is-size-7 mm-muted is-hidden-tablet">{email.subject}</p>
                    </div>

                    <div className="column is-hidden-mobile">
                      <p className="is-size-6 mm-subject">{email.subject}</p>
                    </div>

                    <div className="column is-narrow has-text-right">
                      <span className="icon mm-view-icon">
                        <i className="fas fa-envelope-open-text"></i>
                      </span>
                    </div>
                  </div>
                );
              })}

              {selectedEmail && (
                <div className="p-4 mm-detail">
                  <div className="is-flex is-justify-content-space-between is-align-items-center mb-4 mm-detail-head">
                    <div className="buttons mb-0">
                      <button className="button is-light is-small" onClick={() => setSelectedEmail(null)} type="button">
                        <span className="icon">←</span>
                        <span className="is-hidden-mobile">返回</span>
                      </button>
                      <button className="button is-primary is-small" onClick={() => handleViewFullScreen(selectedEmail)} type="button">
                        <span className="icon">⛶</span>
                        <span className="is-hidden-mobile">新窗口查看</span>
                      </button>
                    </div>
                    {selectedEmail.received_at && (
                      <p className="mm-muted is-size-7">
                        {new Date(selectedEmail.received_at).toLocaleString()}
                      </p>
                    )}
                  </div>

                  <p className="has-text-weight-semibold mb-2">
                    {selectedEmail.from_name ? (
                      <>发件人：{selectedEmail.from_name} {" <"}{selectedEmail.from}{">"}</>
                    ) : (
                      <>发件人：{selectedEmail.from}</>
                    )}
                  </p>

                  <p className="is-size-6 has-text-weight-bold mb-3 mm-subject">{selectedEmail.subject}</p>

                  {selectedEmail.verification_code && (
                    <div className="mm-code-banner">
                      <div>
                        <div className="mm-code-banner-label">识别到的验证码</div>
                        <div className="mm-code-banner-code">{selectedEmail.verification_code}</div>
                      </div>
                      <button className="button is-primary is-small" onClick={() => handleCopyCode(selectedEmail.verification_code as string)} type="button">
                        <span className="icon"><i className={copiedCode === selectedEmail.verification_code ? "fas fa-check" : "fas fa-copy"}/></span>
                        <span>{copiedCode === selectedEmail.verification_code ? '已复制' : '复制验证码'}</span>
                      </button>
                    </div>
                  )}

                  <div className="mm-mail-frame">
                    <iframe
                      srcDoc={selectedEmail.html ?? ''}
                      sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                      style={{
                        width: "100%",
                        border: "none",
                        minHeight: "300px",
                      }}
                      onLoad={(e) => {
                        const iframe = e.target as HTMLIFrameElement;
                        const doc = iframe.contentDocument;
                        if (!doc) {
                          return;
                        }

                        openLinksInNewTab(doc);

                        // Auto-resize iframe to fit its content
                        const resize = () => {
                          iframe.style.height = doc.body.scrollHeight + "px";
                        };
                        resize();
                        // Observe size changes (e.g. images loading)
                        const observer = new ResizeObserver(resize);
                        observer.observe(doc.body);
                      }}
                    />
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}

export default Inbox;
