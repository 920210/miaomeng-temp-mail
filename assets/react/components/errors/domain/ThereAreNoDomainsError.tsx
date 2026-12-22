const ThereAreNoDomainsError = () => {
  return (
    <div className="columns is-centered">
      <div className="column is-8">
        <div className="notification is-warning has-text-centered">
          还没有配置可用域名，请管理员先在 <a target="_blank" href="/admin">后台</a> 添加域名。
        </div>
      </div>
    </div>
  );
}

export default ThereAreNoDomainsError;
