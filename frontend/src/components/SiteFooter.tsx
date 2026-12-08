import type { Layout } from "@/lib/api";
import { SocialIcons, socialList } from "./SocialIcons";

const Out = () => (
  <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden>
    <path d="M1 11L11 1M11 1V10.6M11 1H1.4" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
  </svg>
);

export function SiteFooter({ layout }: { layout: Layout }) {
  const { contact, footer, social } = layout;
  const tel = (v: string) => `tel:${v.replace(/[^\d+]/g, "")}`;

  return (
    <footer className="site-footer">
      <div className="footer-grid">
        <div>
          <div className="footer-contacts">
            {contact.hotline && (
              <a className="ft-link" href={tel(contact.hotline)}>
                Hotline: {contact.hotline} <Out />
              </a>
            )}
            {contact.sales_phone && (
              <a className="ft-link" href={tel(contact.sales_phone)}>
                Sales: {contact.sales_phone} <Out />
              </a>
            )}
            {contact.email && (
              <a className="ft-link" href={`mailto:${contact.email}`}>
                Email: {contact.email} <Out />
              </a>
            )}
          </div>
          <div className="footer-bottom">
            {footer.copyright && <p>{footer.copyright}</p>}
            {footer.copyright && footer.footer_text && <span className="ft-sep" aria-hidden>|</span>}
            {footer.footer_text && <p className="whitespace-pre-line">{footer.footer_text}</p>}
          </div>
        </div>

        <div className="footer-right">
          {contact.address && (
            <>
              <h2>Address</h2>
              <address>{contact.address}</address>
            </>
          )}
          <SocialIcons items={socialList(social)} className="footer-social" />
        </div>
      </div>
    </footer>
  );
}
