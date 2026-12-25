import { useState } from 'react'
import { useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { propertyApi } from '@/api/energy'
import { Spinner } from '@/components/ui/Card'
import { clsx } from 'clsx'
import { OverviewTab } from './tabs/OverviewTab'
import { AppliancesTab } from './tabs/AppliancesTab'
import { RoomsTab } from './tabs/RoomsTab'
import { TariffsTab } from './tabs/TariffsTab'
import { ReadingsTab } from './tabs/ReadingsTab'
import { BillsTab } from './tabs/BillsTab'
import { SplitTab } from './tabs/SplitTab'

const tabs = [
  { key: 'overview', label: 'Overview' },
  { key: 'appliances', label: 'Appliances' },
  { key: 'rooms', label: 'Rooms' },
  { key: 'tariffs', label: 'Tariff' },
  { key: 'readings', label: 'Meter readings' },
  { key: 'bills', label: 'Bill history' },
  { key: 'split', label: 'Fair Split' },
] as const

type TabKey = (typeof tabs)[number]['key']

export default function PropertyDetailPage() {
  const { id } = useParams<{ id: string }>()
  const propertyId = Number(id)
  const [tab, setTab] = useState<TabKey>('overview')

  const { data: property, isLoading } = useQuery({
    queryKey: ['property', propertyId],
    queryFn: () => propertyApi.get(propertyId),
  })

  if (isLoading) return <Spinner />
  if (!property) return <p className="text-sm text-ink3">Property not found.</p>

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-xl font-bold capitalize">
          {property.name} <span className="text-sm font-normal text-ink3">· {property.type}</span>
        </h1>
      </div>

      <div className="mb-6 flex gap-1 overflow-x-auto border-b border-line">
        {tabs.map(({ key, label }) => (
          <button
            key={key}
            onClick={() => setTab(key)}
            className={clsx(
              'whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition',
              tab === key
                ? 'border-accent-400 text-accent-300'
                : 'border-transparent text-ink3 hover:text-ink',
            )}
          >
            {label}
          </button>
        ))}
      </div>

      {tab === 'overview' && <OverviewTab propertyId={propertyId} />}
      {tab === 'appliances' && <AppliancesTab property={property} />}
      {tab === 'rooms' && <RoomsTab propertyId={propertyId} />}
      {tab === 'tariffs' && <TariffsTab propertyId={propertyId} />}
      {tab === 'readings' && <ReadingsTab propertyId={propertyId} />}
      {tab === 'bills' && <BillsTab propertyId={propertyId} />}
      {tab === 'split' && <SplitTab propertyId={propertyId} />}
    </div>
  )
}
