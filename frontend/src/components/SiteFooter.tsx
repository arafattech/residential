import type { Layout } from "@/lib/api";
import { SocialIcons, socialList } from "./SocialIcons";

export function SiteFooter({ layout }: { layout: Layout }) {
  const { contact, footer, social } = layout;
  const tel = (v: string) => `tel:${v.replace(/[^\d+]/g, "")}`;

  return (
    <footer className="site-footer">
      <div className="footer-grid">
        <div>
          <div className="footer-contacts">
            {contact.hotline && (
              <p className="m-0">
                Hotline: <a href={tel(contact.hotline)}>{contact.hotline}</a>
              </p>
            )}
            {contact.sales_phone && (
              <p className="m-0">
                Sales: <a href={tel(contact.sales_phone)}>{contact.sales_phone}</a>
              </p>
            )}
            {contact.email && (
              <p className="m-0">
                Email: <a href={`mailto:${contact.email}`}>{contact.email}</a>
              </p>
            )}
          </div>
          <div className="footer-bottom">
            {footer.copyright && <p>{footer.copyright}</p>}
            {footer.footer_text && <p className="mt-2 whitespace-pre-line">{footer.footer_text}</p>}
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
