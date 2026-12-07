/** Re-mounts on every navigation, which replays the soft fade-in (page transition). */
export default function Template({ children }: { children: React.ReactNode }) {
  return <div className="page-fade">{children}</div>;
}
