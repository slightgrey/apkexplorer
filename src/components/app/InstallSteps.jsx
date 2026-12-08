/**
 * How to install tab (DESIGN.md §5): the alert, then the app's steps or the default steps.
 */
import { ShieldCheck } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useData } from '@/lib/data';

export default function InstallSteps({ app }) {
  const { settings } = useData();
  const own = (app.install_steps || []).filter((s) => s.title || s.body);
  const steps = own.length ? own : settings.appPage.installSteps.map((s) => ({ title: s.title, body: s.body, image_url: '' }));

  return (
    <div className="grid gap-5">
      {settings.appPage.installAlert && (
        <Alert>
          <ShieldCheck />
          <AlertDescription>{settings.appPage.installAlert}</AlertDescription>
        </Alert>
      )}
      <ol className="grid gap-5">
        {steps.map((step, i) => (
          <li key={i} className="flex gap-4">
            <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary font-mono text-xs font-medium text-primary-foreground" aria-hidden="true">
              {i + 1}
            </span>
            <div className="min-w-0 flex-1 pt-0.5">
              <h3 className="text-sm font-semibold">
                <span className="sr-only">Step {i + 1}: </span>
                {step.title}
              </h3>
              {step.body && <p className="mt-1 text-sm whitespace-pre-line text-muted-foreground">{step.body}</p>}
              {step.image_url && <img src={step.image_url} alt="" loading="lazy" className="mt-3 max-h-80 w-auto rounded-lg border" />}
            </div>
          </li>
        ))}
      </ol>
    </div>
  );
}
