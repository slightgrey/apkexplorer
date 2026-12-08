/**
 * "Report a problem" (DESIGN.md §5.2): the contact form, preset to the problem topic and app.
 */
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useData } from '@/lib/data';
import ContactForm from '@/components/forms/ContactForm';

export default function ReportProblemDialog({ app, open, onOpenChange }) {
  const { settings } = useData();
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[92dvh] overflow-y-auto sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Report a problem with {app.title}</DialogTitle>
          <DialogDescription>Tell me what went wrong. Your message includes the app and version{app.version ? ` (v${app.version})` : ''}.</DialogDescription>
        </DialogHeader>
        {open && <ContactForm app={app} defaultTopic={settings.contact.problemTopic} />}
      </DialogContent>
    </Dialog>
  );
}
