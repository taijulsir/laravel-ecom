import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { SelectField, TextField } from '@/components/field'
import { ErrorAlert, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import { label } from '@/lib/format'
import { REPORT_TYPES } from '@/lib/types'

export function GenerateReportForm() {
  const queryClient = useQueryClient()
  const [type, setType] = useState('orders')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const generateReport = useMutation({
    mutationFn: () =>
      api.post('admin/reports', { type, from: from || undefined, to: to || undefined }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin', 'reports'] }),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    generateReport.mutate()
  }

  return (
    <form
      aria-label="Generate report"
      className="space-y-3 rounded-lg border p-4"
      onSubmit={handleSubmit}
    >
      <ErrorAlert error={generateReport.error} />
      <SuccessAlert show={generateReport.isSuccess}>Report queued.</SuccessAlert>
      <div className="flex flex-wrap items-end gap-3">
        <SelectField
          label="Type"
          value={type}
          onChange={(event) => setType(event.target.value)}
          error={fieldError(generateReport.error, 'type')}
        >
          {REPORT_TYPES.map((reportType) => (
            <option key={reportType} value={reportType}>
              {label(reportType)}
            </option>
          ))}
        </SelectField>
        <TextField
          label="From"
          type="date"
          value={from}
          onChange={(event) => setFrom(event.target.value)}
          error={fieldError(generateReport.error, 'from')}
        />
        <TextField
          label="To"
          type="date"
          value={to}
          onChange={(event) => setTo(event.target.value)}
          error={fieldError(generateReport.error, 'to')}
        />
        <Button type="submit" disabled={generateReport.isPending}>
          Generate
        </Button>
      </div>
    </form>
  )
}
